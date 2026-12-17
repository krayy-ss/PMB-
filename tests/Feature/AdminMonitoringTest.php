<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/**
 * Memastikan bagian admin mendapat informasi yang cukup untuk memantau
 * email/OTP dan aktivitas sistem, tanpa membocorkan kode OTP atau kredensial.
 */
class AdminMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::where('role', 'admin')->where('is_active', true)->orderBy('id')->firstOrFail();
    }

    private function calonMurid(array $atribut = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ], $atribut));
    }

    private function mailSelaluGagal(string $pesan = '535-5.7.8 Username and Password not accepted'): void
    {
        Mail::shouldReceive('to')->andReturnSelf();
        Mail::shouldReceive('send')->andThrow(new RuntimeException($pesan));
    }

    public function test_admin_menerima_notifikasi_saat_otp_verifikasi_gagal(): void
    {
        $this->mailSelaluGagal();

        $this->post('/daftar', [
            'name' => 'Gagal Kirim OTP',
            'email' => 'gagal.otp@test.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('verification.notice'));

        $admin = $this->admin();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'judul' => 'Pengiriman OTP Gagal',
        ]);

        $notif = $admin->notifications()
            ->where('judul', 'Pengiriman OTP Gagal')
            ->latest('id')
            ->firstOrFail();

        $this->assertStringContainsString('gagal.otp@test.com', $notif->pesan);
        $this->assertStringContainsString('autentikasi', $notif->pesan);
        $this->assertStringNotContainsString('535', $notif->pesan);
        $this->assertSame(route('admin.email.index'), $notif->tautan);
    }

    public function test_admin_menerima_notifikasi_saat_otp_reset_gagal(): void
    {
        $user = $this->calonMurid(['email' => 'reset.notif@test.com']);

        $this->mailSelaluGagal('Connection could not be established with host "127.0.0.1:1025"');

        $this->post('/lupa-password', ['email' => $user->email])
            ->assertSessionHas('error');

        $admin = $this->admin();

        $notif = $admin->notifications()
            ->where('judul', 'Pengiriman OTP Gagal')
            ->latest('id')
            ->firstOrFail();

        $this->assertStringContainsString('reset kata sandi', $notif->pesan);
        $this->assertStringContainsString('reset.notif@test.com', $notif->pesan);
        $this->assertStringContainsString('koneksi', $notif->pesan);
        $this->assertStringNotContainsString('127.0.0.1', $notif->pesan);
    }

    public function test_admin_menerima_notifikasi_saat_ada_pendaftar_baru(): void
    {
        Mail::fake();

        $this->post('/daftar', [
            'name' => 'Pendaftar Baru Test',
            'email' => 'pendaftar.baru@test.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('verification.notice'));

        $admin = $this->admin();

        $notif = $admin->notifications()
            ->where('judul', 'Pendaftar Baru')
            ->latest('id')
            ->firstOrFail();

        $this->assertStringContainsString('Pendaftar Baru Test', $notif->pesan);
        $this->assertStringContainsString('pendaftar.baru@test.com', $notif->pesan);
        $this->assertSame(route('admin.calon-murid.index'), $notif->tautan);
    }

    public function test_halaman_pemantauan_email_menampilkan_status_tanpa_kode_otp(): void
    {
        $user = $this->calonMurid(['email' => 'pantau@test.com']);

        ActivityLog::create([
            'user_id' => null,
            'action' => 'otp.gagal_dikirim',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'description' => 'Pengiriman kode OTP verifikasi email gagal.',
            'new_values' => [
                'email' => 'pantau@test.com',
                'mailer' => 'smtp',
                'kategori_gagal' => 'autentikasi',
            ],
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.email.index'))
            ->assertOk()
            ->assertSee('Pemantauan Email')
            ->assertSee('pantau@test.com')
            ->assertSee('autentikasi')
            ->assertSee('Kode OTP tidak ditampilkan')
            ->assertDontSee('123456');
    }

    public function test_halaman_pemantauan_email_bisa_difilter_status_gagal(): void
    {
        ActivityLog::create([
            'action' => 'otp.dikirim',
            'description' => 'Kode OTP verifikasi email dikirim.',
            'new_values' => ['email' => 'sukses@test.com', 'mailer' => 'smtp'],
        ]);

        ActivityLog::create([
            'action' => 'otp.gagal_dikirim',
            'description' => 'Pengiriman kode OTP verifikasi email gagal.',
            'new_values' => ['email' => 'gagal@test.com', 'mailer' => 'smtp', 'kategori_gagal' => 'timeout'],
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.email.index', ['status' => 'gagal']))
            ->assertOk()
            ->assertSee('gagal@test.com')
            ->assertSee('timeout')
            ->assertDontSee('sukses@test.com');
    }

    public function test_halaman_log_aktivitas_global_bisa_difilter(): void
    {
        $admin = $this->admin();

        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'dokumen.disetujui',
            'description' => 'Admin menyetujui dokumen Kartu Keluarga.',
            'ip_address' => '127.0.0.1',
        ]);

        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'seleksi.hasil_ditetapkan',
            'description' => 'Admin menetapkan hasil seleksi Diterima.',
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.aktivitas.index'))
            ->assertOk()
            ->assertSee('Log Aktivitas')
            ->assertSee('Admin menyetujui dokumen Kartu Keluarga.')
            ->assertSee('Admin menetapkan hasil seleksi Diterima.');

        $this->actingAs($admin)
            ->get(route('admin.aktivitas.index', ['action' => 'dokumen.disetujui']))
            ->assertOk()
            ->assertSee('Dokumen disetujui')
            ->assertSee('Admin menyetujui dokumen Kartu Keluarga.')
            ->assertDontSee('Admin menetapkan hasil seleksi Diterima.');
    }

    public function test_calon_murid_tidak_boleh_mengakses_halaman_pemantauan_admin(): void
    {
        $calonMurid = $this->calonMurid();

        $this->actingAs($calonMurid)
            ->get(route('admin.email.index'))
            ->assertRedirect(route('calon-murid.dashboard'));

        $this->actingAs($calonMurid)
            ->get(route('admin.aktivitas.index'))
            ->assertRedirect(route('calon-murid.dashboard'));
    }
}
