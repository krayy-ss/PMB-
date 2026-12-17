<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    private function pengguna(): User
    {
        return User::factory()->create([
            'name' => 'Pemilik Akun',
            'email' => 'pemilik@test.com',
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make('password-lama'),
        ]);
    }

    private function kirimOtp(User $user): string
    {
        $this->post('/lupa-password', ['email' => $user->email])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('success');

        $kode = null;

        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use (&$kode) {
            $kode = $mail->code;

            return $mail->hasTo($mail->user->email);
        });

        $this->assertNotNull($kode);
        $this->assertSame(6, strlen($kode));

        return $kode;
    }

    public function test_kirim_otp_reset_kata_sandi(): void
    {
        $user = $this->pengguna();

        $kode = $this->kirimOtp($user);

        $user->refresh();

        $this->assertNotNull($user->reset_code);
        $this->assertTrue(Hash::check($kode, $user->reset_code));
        $this->assertNotNull($user->reset_code_expires_at);
        $this->assertNotNull($user->reset_sent_at);
        $this->assertSame(0, $user->reset_attempts);
    }

    public function test_email_tidak_terdaftar_tidak_membocorkan_data_akun(): void
    {
        $this->post('/lupa-password', ['email' => 'tidak-ada@test.com'])
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertNothingSent();
    }

    public function test_kode_otp_salah_tidak_mengubah_kata_sandi(): void
    {
        $user = $this->pengguna();
        $this->kirimOtp($user);

        $this->post('/reset-password', [
            'code' => '000000',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHas('error');

        $user->refresh();

        $this->assertSame(1, $user->reset_attempts);
        $this->assertTrue(Hash::check('password-lama', $user->password));
        $this->assertFalse(Hash::check('kata-sandi-baru', $user->password));
    }

    public function test_otp_benar_mengubah_kata_sandi_dan_menghapus_kode(): void
    {
        $user = $this->pengguna();
        $kode = $this->kirimOtp($user);

        $this->post('/reset-password', [
            'code' => $kode,
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user->refresh();

        $this->assertTrue(Hash::check('kata-sandi-baru', $user->password));
        $this->assertNull($user->reset_code);
        $this->assertNull($user->reset_code_expires_at);
        $this->assertSame(0, $user->reset_attempts);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'kata-sandi-baru',
        ])->assertRedirect(route('calon-murid.dashboard'));
    }

    public function test_kirim_ulang_otp_dibatasi_cooldown(): void
    {
        $user = $this->pengguna();
        $this->kirimOtp($user);

        $this->post('/lupa-password', ['email' => $user->email])
            ->assertSessionHas('warning');

        Mail::assertSentCount(1);
    }

    public function test_kode_otp_kedaluwarsa_ditolak(): void
    {
        $user = $this->pengguna();
        $kode = $this->kirimOtp($user);

        $user->forceFill([
            'reset_code_expires_at' => now()->subMinute(),
        ])->save();

        $this->post('/reset-password', [
            'code' => $kode,
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHas('error');

        $user->refresh();

        $this->assertTrue(Hash::check('password-lama', $user->password));
    }
}
