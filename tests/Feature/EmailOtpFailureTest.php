<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\MailFailure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/**
 * Memastikan kegagalan pengiriman email OTP ditangani dengan jujur:
 * tidak ada pesan "berhasil" palsu, OTP lama tidak hilang, dan kredensial
 * tidak bocor ke log maupun halaman.
 */
class EmailOtpFailureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    /**
     * Ganti mailer dengan tiruan yang selalu gagal.
     */
    private function mailSelaluGagal(string $pesan = 'Failed to authenticate on SMTP server with username "pengirim@contoh.com" 535-5.7.8 BadCredentials'): void
    {
        Mail::shouldReceive('to')->andReturnSelf();
        Mail::shouldReceive('send')->andThrow(new RuntimeException($pesan));
    }

    private function calonMuridBelumVerifikasi(array $atribut = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => null,
            'password' => Hash::make('password'),
        ], $atribut));
    }

    public function test_registrasi_saat_email_gagal_tidak_menampilkan_pesan_berhasil(): void
    {
        $this->mailSelaluGagal();

        $response = $this->post('/daftar', [
            'name' => 'Gagal Kirim',
            'email' => 'gagal.kirim@test.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('warning');
        $response->assertSessionMissing('success');

        $user = User::where('email', 'gagal.kirim@test.com')->firstOrFail();

        // Tidak boleh ada kode aktif dari pengiriman yang gagal.
        $this->assertNull($user->verification_code);
        $this->assertNull($user->verification_code_expires_at);
        $this->assertNull($user->verification_sent_at);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'otp.gagal_dikirim',
            'subject_id' => $user->id,
        ]);
    }

    public function test_halaman_verifikasi_tidak_mengklaim_kode_terkirim_tanpa_kode_aktif(): void
    {
        $user = $this->calonMuridBelumVerifikasi(['email' => 'tanpa.kode@test.com']);

        $this->withSession(['verification_email' => $user->email])
            ->get(route('verification.notice'))
            ->assertStatus(200)
            ->assertSee('Belum ada kode OTP aktif')
            ->assertDontSee('telah dikirim');
    }

    public function test_halaman_verifikasi_menampilkan_kode_terkirim_bila_kode_aktif(): void
    {
        $user = $this->calonMuridBelumVerifikasi(['email' => 'ada.kode@test.com']);

        $user->forceFill([
            'verification_code' => Hash::make('123456'),
            'verification_code_expires_at' => now()->addMinutes(10),
            'verification_sent_at' => now(),
            'verification_attempts' => 0,
        ])->save();

        $this->withSession(['verification_email' => $user->email])
            ->get(route('verification.notice'))
            ->assertStatus(200)
            ->assertSee('telah dikirim');
    }

    public function test_kirim_ulang_gagal_tidak_menghapus_kode_lama_dan_memberi_pesan_aman(): void
    {
        $user = $this->calonMuridBelumVerifikasi(['email' => 'kode.lama@test.com']);

        $user->forceFill([
            'verification_code' => Hash::make('123456'),
            'verification_code_expires_at' => now()->addMinutes(10),
            'verification_sent_at' => now()->subMinutes(5),
            'verification_attempts' => 0,
        ])->save();

        $this->mailSelaluGagal();

        $response = $this->withSession(['verification_email' => $user->email])
            ->post(route('verification.resend'));

        $response->assertSessionHas('error');
        $response->assertSessionMissing('success');

        $pesan = (string) session('error');
        $this->assertStringNotContainsString('535', $pesan);
        $this->assertStringNotContainsString('smtp', strtolower($pesan));

        // Kode lama yang masih berlaku tidak boleh hilang.
        $user->refresh();
        $this->assertNotNull($user->verification_code);
        $this->assertTrue(Hash::check('123456', $user->verification_code));
        $this->assertTrue($user->verification_code_expires_at->isFuture());
    }

    public function test_reset_kata_sandi_saat_email_gagal_tidak_menampilkan_pesan_berhasil(): void
    {
        $user = User::factory()->create([
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'email' => 'reset.gagal@test.com',
            'password' => Hash::make('password-lama'),
        ]);

        $this->mailSelaluGagal();

        $response = $this->post('/lupa-password', ['email' => $user->email]);

        $response->assertSessionHas('error');
        $response->assertSessionMissing('success');

        $user->refresh();
        $this->assertNull($user->reset_code);
        $this->assertNull($user->reset_code_expires_at);
        $this->assertNull($user->reset_sent_at);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'password_reset.otp_gagal_dikirim',
            'subject_id' => $user->id,
        ]);
    }

    public function test_log_kegagalan_tidak_memuat_kredensial_atau_kode_otp(): void
    {
        config([
            'mail.mailers.smtp.username' => 'rahasia@contoh.com',
            'mail.mailers.smtp.password' => 'abcdefghijklmnop',
            'mail.from.address' => 'rahasia@contoh.com',
        ]);

        Log::spy();

        $this->mailSelaluGagal(
            'Failed to authenticate on SMTP server with username "rahasia@contoh.com" '
            .'using password "abcdefghijklmnop": 535-5.7.8 BadCredentials'
        );

        $this->post('/daftar', [
            'name' => 'Log Aman',
            'email' => 'log.aman@test.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('verification.notice'));

        Log::shouldHaveReceived('error')->withArgs(function (string $pesan, array $konteks = []): bool {
            $isi = (string) json_encode($konteks);

            return ! str_contains($isi, 'rahasia@contoh.com')
                && ! str_contains($isi, 'abcdefghijklmnop')
                && ! array_key_exists('code', $konteks)
                && ! array_key_exists('verification_code', $konteks)
                && ($konteks['kategori'] ?? null) === MailFailure::AUTENTIKASI;
        });
    }

    public function test_kategori_kegagalan_email_dikenali(): void
    {
        $this->assertSame(
            MailFailure::AUTENTIKASI,
            MailFailure::kategori(new RuntimeException('535-5.7.8 Username and Password not accepted'))
        );

        $this->assertSame(
            MailFailure::KONEKSI,
            MailFailure::kategori(new RuntimeException('Connection could not be established with host "127.0.0.1:1025"'))
        );

        $this->assertSame(
            MailFailure::TIMEOUT,
            MailFailure::kategori(new RuntimeException('Maximum execution time of 30 seconds exceeded'))
        );

        $this->assertSame(
            MailFailure::TIDAK_DIKENAL,
            MailFailure::kategori(new RuntimeException('Kesalahan tak terduga'))
        );

        $pesan = MailFailure::pesanPengguna(new RuntimeException('535-5.7.8 BadCredentials'));
        $this->assertStringNotContainsString('535', $pesan);
        $this->assertStringContainsString('autentikasi', $pesan);
    }
}
