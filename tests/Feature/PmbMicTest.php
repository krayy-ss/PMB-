<?php

namespace Tests\Feature;

use App\Mail\EmailVerificationMail;
use App\Models\CalonMurid;
use App\Models\Pendaftaran;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PmbMicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();
        $this->seed();
    }

    private function calonMuridBaru(): User
    {
        return User::factory()->create([
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);
    }

    private function tahunPenerimaan(): int
    {
        return (int) config('pmb.tahun_penerimaan', (int) date('Y'));
    }

    private function dataDiriValid(array $overrides = []): array
    {
        return array_merge([
            'nama_lengkap' => 'Budi Pratama',
            'nisn' => '0098765432',
            'nik' => '3201998877665544',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => ($this->tahunPenerimaan() - 13).'-06-15',
            'jenis_kelamin' => 'Laki-laki',
            'agama' => 'Islam',
            'no_hp' => '089911223344',
            'alamat' => 'Jl. Merdeka No. 100, Bandung',
            'asal_sekolah' => 'SD Negeri 1 Bandung',
            'npsn' => '20220001',
            'jenjang_pendidikan_sebelumnya' => 'SD/MI',
            'bantuan_pendidikan' => ['tidak_ada'],
        ], $overrides);
    }

    public function test_public_pages_load_successfully(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('Pondok Pesantren MIC');
        $this->get('/informasi')->assertStatus(200)->assertSee('Jalur Pendidikan');
        $this->get('/persyaratan')->assertStatus(200)->assertSee('Pas Foto');
        $this->get('/alur-pendaftaran')->assertStatus(200)->assertSee('Registrasi Akun');
        $this->get('/jadwal')->assertStatus(200)->assertSee('Gelombang 1');
        $this->get('/faq')->assertStatus(200)->assertSee('Tanya Jawab');
    }

    public function test_registration_sends_otp_and_requires_email_verification(): void
    {
        Mail::fake();

        $response = $this->post('/daftar', [
            'name' => 'Budi Pratama',
            'email' => 'budi@test.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'budi@test.com')->firstOrFail();

        $this->assertSame('calon_murid', $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertNotNull($user->verification_code);
        $this->assertNotNull($user->verification_code_expires_at);
        $this->assertDatabaseHas('calon_murids', ['nama_lengkap' => 'Budi Pratama']);

        $otp = null;
        Mail::assertSent(EmailVerificationMail::class, function (EmailVerificationMail $mail) use ($user, &$otp) {
            $otp = $mail->code;

            return $mail->hasTo($user->email);
        });
        $this->assertNotNull($otp, 'Kode OTP harus dikirim ke email akun melalui EmailVerificationMail.');

        $this->get(route('verification.notice'))
            ->assertStatus(200)
            ->assertSee('Verifikasi Email Anda');

        // Calon murid yang belum verifikasi tidak boleh masuk dashboard.
        $loginRes = $this->post('/login', [
            'email' => 'budi@test.com',
            'password' => 'secret123',
        ]);

        $loginRes->assertRedirect(route('verification.notice'));
        $this->assertGuest();

        // Verifikasi dengan kode OTP.
        $this->post('/email/verifikasi', ['code' => $otp])
            ->assertRedirect(route('calon-murid.dashboard'));

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->verification_code);
        $this->assertAuthenticatedAs($user);

        // Perubahan email tanpa password saat ini harus ditolak.
        $this->post('/calon-murid/profil', [
            'name' => 'Budi Pratama',
            'email' => 'email-baru@test.com',
            'phone' => '089911223344',
        ])->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'budi@test.com',
        ]);

        // Perubahan email dengan password benar memicu verifikasi ulang.
        $this->post('/calon-murid/profil', [
            'name' => 'Budi Pratama',
            'email' => 'email-baru@test.com',
            'phone' => '089911223344',
            'current_password' => 'secret123',
        ])->assertRedirect(route('verification.notice'));

        $user->refresh();
        $this->assertSame('email-baru@test.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertGuest();

        // Verifikasi ulang email baru.
        $otpBaru = null;
        Mail::assertSent(EmailVerificationMail::class, function (EmailVerificationMail $mail) use (&$otpBaru) {
            if ($mail->hasTo('email-baru@test.com')) {
                $otpBaru = $mail->code;
            }

            return true;
        });
        $this->assertNotNull($otpBaru);
        session(['verification_email' => 'email-baru@test.com']);
        $this->post('/email/verifikasi', ['code' => $otpBaru])
            ->assertRedirect(route('calon-murid.dashboard'));

        // Login ulang setelah verifikasi berhasil masuk dashboard.
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'email-baru@test.com',
            'password' => 'secret123',
        ])->assertRedirect(route('calon-murid.dashboard'));
    }

    public function test_calon_murid_flow_and_jalur_pendidikan_validation(): void
    {
        $user = $this->calonMuridBaru();
        $this->actingAs($user);

        // 1. Dashboard access
        $this->get('/calon-murid/dashboard')->assertStatus(200);
        $this->get('/calon-murid/data-diri')->assertStatus(200)->assertSee('Data Diri Calon Santri');
        $this->get('/calon-murid/dokumen')->assertStatus(200)->assertSee('Dokumen Persyaratan');

        // 2. Data diri tidak valid harus memberi pesan error yang jelas.
        $this->post('/calon-murid/data-diri', $this->dataDiriValid([
            'nama_lengkap' => '',
            'nisn' => '123',
            'nik' => '123',
            'no_hp' => 'bukan-nomor',
        ]))->assertSessionHasErrors(['nama_lengkap', 'nisn', 'nik', 'no_hp']);

        // 3. Update Data Diri dengan data valid.
        $this->post('/calon-murid/data-diri', $this->dataDiriValid())
            ->assertSessionHas('success');

        // 4. Update Orang Tua
        $this->post('/calon-murid/orang-tua', [
            'nama_ayah' => 'Suryanto',
            'pekerjaan_ayah' => 'PNS',
            'no_hp_ayah' => '081233445566',
            'nama_ibu' => 'Siti Nurhayati',
            'pekerjaan_ibu' => 'Ibu Rumah Tangga',
            'no_hp_ibu' => '081233445577',
        ])->assertSessionHas('success');

        // 5. Pilih Jalur Pendidikan (MTs MIC sesuai usia 13 tahun).
        $this->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MTs MIC',
        ])->assertSessionHas('success');

        // 6. Tidak dapat submit sebelum dokumen lengkap.
        $this->post('/calon-murid/pendaftaran/submit')
            ->assertRedirect(route('calon-murid.pendaftaran'))
            ->assertSessionHas('error');

        // 7. Upload 5 dokumen persyaratan.
        foreach (Pendaftaran::DOKUMEN_WAJIB as $doc) {
            $payload = [
                'jenis_dokumen' => $doc,
                'file_dokumen' => UploadedFile::fake()->create('dokumen.pdf', 500, 'application/pdf'),
            ];

            if ($doc === 'Ijazah/SKL') {
                $payload['jenis_ijazah_skl'] = 'Ijazah';
            }

            $this->post('/calon-murid/dokumen/upload', $payload)->assertSessionHas('success');
        }

        // 8. Submit pendaftaran final.
        $this->post('/calon-murid/pendaftaran/submit')
            ->assertRedirect(route('calon-murid.ringkasan'))
            ->assertSessionHas('success');

        $calonMurid = $user->fresh()->calonMurid;
        $pendaftaran = $calonMurid->latestPendaftaran;

        $this->assertNotNull($pendaftaran->nomor_pendaftaran);
        $this->assertStringStartsWith('PSB-', $pendaftaran->nomor_pendaftaran);
        $this->assertSame('MTs MIC', $pendaftaran->jalur_pendidikan);
        $this->assertSame('Menunggu Verifikasi', $pendaftaran->status_pendaftaran);

        // 9. Ringkasan & cetak bukti.
        $this->get('/calon-murid/ringkasan')->assertStatus(200)->assertSee($pendaftaran->nomor_pendaftaran);
        $this->get('/calon-murid/cetak-bukti')->assertStatus(200)->assertSee($pendaftaran->nomor_pendaftaran);
    }

    public function test_usia_dihitung_dari_tahun_penerimaan_dan_memblokir_jalur_yang_melebihi_batas(): void
    {
        $tahun = $this->tahunPenerimaan();

        $user = $this->calonMuridBaru();
        $this->actingAs($user);

        // Usia 16 tahun (Tahun Penerimaan - Tahun Lahir): melebihi MTs
        // (12-15), masih memenuhi MA (15-21).
        $this->post('/calon-murid/data-diri', $this->dataDiriValid([
            'tanggal_lahir' => ($tahun - 16).'-06-15',
        ]))->assertSessionHas('success');

        $this->post('/calon-murid/pendaftaran/simpan-jalur', ['jalur_pendidikan' => 'MTs MIC'])
            ->assertSessionHas('error');

        $pendaftaran = $user->fresh()->calonMurid->latestPendaftaran;
        $this->assertNull($pendaftaran->jalur_pendidikan);

        // Lulusan SMP/MTs dengan usia 16 tahun memenuhi syarat MA MIC.
        $this->post('/calon-murid/data-diri', $this->dataDiriValid([
            'tanggal_lahir' => ($tahun - 16).'-06-15',
            'asal_sekolah' => 'SMP Negeri 1 Bandung',
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]))->assertSessionHas('success');

        $this->post('/calon-murid/pendaftaran/simpan-jalur', ['jalur_pendidikan' => 'MA MIC'])
            ->assertSessionHas('success');

        // Usia 23 tahun: melebihi MA (15-21), tetapi Tahfidz tanpa batas usia.
        $this->post('/calon-murid/data-diri', $this->dataDiriValid([
            'tanggal_lahir' => ($tahun - 23).'-06-15',
        ]))->assertSessionHas('warning');

        $this->post('/calon-murid/pendaftaran/simpan-jalur', ['jalur_pendidikan' => 'MA MIC'])
            ->assertSessionHas('error');

        $this->post('/calon-murid/pendaftaran/simpan-jalur', ['jalur_pendidikan' => 'MTs MIC'])
            ->assertSessionHas('error');

        $this->post('/calon-murid/pendaftaran/simpan-jalur', ['jalur_pendidikan' => 'Tahfidz MIC'])
            ->assertSessionHas('success');
    }

    public function test_dokumen_terkunci_dan_hanya_admin_yang_dapat_membuka_akses_unggah_ulang(): void
    {
        $user = $this->calonMuridBaru();
        $this->actingAs($user);

        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Pas Foto',
            'file_dokumen' => UploadedFile::fake()->create('foto.pdf', 500, 'application/pdf'),
        ])->assertSessionHas('success');

        $pendaftaran = $user->fresh()->calonMurid->latestPendaftaran;
        $dokumen = $pendaftaran->dokumenPersyaratans()
            ->where('jenis_dokumen', 'Pas Foto')
            ->firstOrFail();
        $this->assertFalse($dokumen->is_reupload_allowed);
        $this->assertTrue($dokumen->isLocked());

        // Siswa tidak dapat mengubah/mengunggah ulang dokumen yang terkunci.
        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Pas Foto',
            'file_dokumen' => UploadedFile::fake()->create('foto-baru.pdf', 500, 'application/pdf'),
        ])->assertSessionHas('error');

        $this->assertSame($dokumen->path_file, $dokumen->fresh()->path_file);

        // Admin harus mengisi catatan saat membuka akses.
        $admin = User::where('email', 'admin@mic.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $this->post(route('admin.dokumen.buka-akses', $dokumen->id), [
            'catatan_admin' => '',
        ])->assertSessionHasErrors('catatan_admin');

        $this->post(route('admin.dokumen.buka-akses', $dokumen->id), [
            'catatan_admin' => 'Foto buram, mohon unggah ulang dengan latar merah.',
        ])->assertSessionHas('warning');

        $dokumen->refresh();
        $this->assertTrue($dokumen->is_reupload_allowed);
        $this->assertSame('Foto buram, mohon unggah ulang dengan latar merah.', $dokumen->catatan_admin);
        $this->assertFalse($dokumen->isLocked());

        // Setelah siswa mengunggah ulang, dokumen otomatis terkunci kembali.
        $this->actingAs($user);
        $reupload = $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Pas Foto',
            'file_dokumen' => UploadedFile::fake()->create('foto-baru.pdf', 500, 'application/pdf'),
        ]);
        $reupload->assertSessionHas('success');

        $dokumen->refresh();
        $this->assertFalse($dokumen->is_reupload_allowed);
        $this->assertTrue($dokumen->isLocked());
        $this->assertSame('Menunggu Verifikasi', $dokumen->status_dokumen);
    }

    public function test_admin_flow_verification_and_reports(): void
    {
        $admin = User::where('email', 'admin@mic.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin/dashboard')->assertStatus(200)->assertSee('Dashboard Admin PSB');

        $this->get('/admin/pendaftaran?jalur_pendidikan=MTs+MIC')->assertStatus(200)->assertSee('MTs MIC');

        $pendaftaran = Pendaftaran::where('status_pendaftaran', 'Menunggu Verifikasi')->first();
        if ($pendaftaran) {
            $this->get("/admin/verifikasi-dokumen/{$pendaftaran->id}")->assertStatus(200);

            $doc = $pendaftaran->dokumenPersyaratans->first();
            if ($doc) {
                $this->post("/admin/dokumen/{$doc->id}/setujui")->assertSessionHas('success');
            }
        }

        $this->get('/admin/laporan?jenis=rekapitulasi')->assertStatus(200)->assertSee('Rekapitulasi');
        $this->get('/admin/laporan?jenis=pendaftaran')->assertStatus(200)->assertSee('Laporan Data Pendaftaran');
        $this->get('/admin/laporan?jenis=calon_murid')->assertStatus(200)->assertSee('Laporan Calon Santri');
        $this->get('/admin/laporan?jenis=dokumen')->assertStatus(200)->assertSee('Laporan Dokumen');
        $this->get('/admin/laporan?jenis=hasil_seleksi')->assertStatus(200)->assertSee('Laporan Hasil Seleksi');
        $this->get('/admin/laporan/cetak?jenis=rekapitulasi')->assertStatus(200)->assertSee('LAPORAN REKAPITULASI');
    }

    public function test_super_admin_has_exclusive_access_and_admin_is_forbidden(): void
    {
        $superAdmin = User::where('email', 'superadmin@mic.sch.id')->firstOrFail();
        $this->assertTrue($superAdmin->isSuperAdmin());

        $this->actingAs($superAdmin);
        $this->get('/admin/super-admin/akun-admin')
            ->assertStatus(200)
            ->assertSee('Manajemen Akun Admin');

        // Super Admin dapat membuat akun admin baru dengan password kuat.
        $this->post('/admin/super-admin/akun-admin', [
            'name' => 'Admin Baru',
            'email' => 'adminbaru@mic.sch.id',
            'phone' => '081200000099',
            'password' => 'Rahasia#2026!',
            'password_confirmation' => 'Rahasia#2026!',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'adminbaru@mic.sch.id',
            'role' => 'admin',
            'is_super_admin' => false,
        ]);

        // Admin biasa tidak boleh mengakses menu Super Admin.
        $admin = User::where('email', 'admin@mic.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $this->get('/admin/super-admin/akun-admin')->assertStatus(403);

        // Calon murid tidak boleh mengakses dashboard admin.
        $calon = $this->calonMuridBaru();
        $this->actingAs($calon);
        $this->get('/admin/dashboard')->assertRedirect(route('calon-murid.dashboard'));
    }

    public function test_login_terkunci_setelah_terlalu_banyak_percobaan_gagal(): void
    {
        $admin = User::where('email', 'admin@mic.sch.id')->firstOrFail();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'admin@mic.sch.id',
                'password' => 'password-salah',
            ])->assertSessionHasErrors('email');
        }

        $admin->refresh();
        $this->assertSame(5, $admin->failed_login_attempts);
        $this->assertNotNull($admin->locked_until);
        $this->assertTrue($admin->isLocked());

        // Password benar tetap ditolak selama akun terkunci.
        $this->post('/login', [
            'email' => 'admin@mic.sch.id',
            'password' => env('ADMIN_PASSWORD', 'Admin#PMB2026!'),
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_kepala_sekolah_read_only_access(): void
    {
        $kepsek = User::where('role', 'kepala_sekolah')->firstOrFail();
        $this->actingAs($kepsek);

        $this->get('/kepala-sekolah/dashboard')->assertStatus(200)->assertSee('READ ONLY');
        $this->get('/kepala-sekolah/laporan')->assertStatus(200);
        $this->get('/kepala-sekolah/rekapitulasi')->assertStatus(200)
            ->assertSee('MTs MIC')
            ->assertSee('MA MIC')
            ->assertSee('Tahfidz MIC');

        $this->get('/admin/dashboard')->assertRedirect(route('kepala-sekolah.dashboard'));
    }

    // =====================================================================
    // Tahun ajaran berbasis database, snapshot, dan filter laporan
    // =====================================================================

    public function test_super_admin_mengelola_tahun_ajaran_di_database(): void
    {
        $superAdmin = User::where('email', 'superadmin@mic.sch.id')->firstOrFail();
        $this->actingAs($superAdmin);

        $this->get(route('admin.super-admin.tahun-ajaran.index'))
            ->assertOk()
            ->assertSee('Pengaturan Tahun Ajaran')
            ->assertSee('data pendaftaran lama');

        $tahunBaru = (int) TahunAjaran::tahunAktif() + 2;

        $this->post(route('admin.super-admin.tahun-ajaran.store'), [
            'tahun' => $tahunBaru,
            'nama' => $tahunBaru.'/'.($tahunBaru + 1),
            'keterangan' => 'Pengujian tahun ajaran.',
        ])->assertSessionHas('success');

        $baru = TahunAjaran::where('tahun', $tahunBaru)->firstOrFail();
        $this->assertFalse($baru->is_active);

        // Perubahan tahun aktif wajib dikonfirmasi karena sudah ada data.
        $this->post(route('admin.super-admin.tahun-ajaran.aktifkan', $baru->id))
            ->assertSessionHas('error');

        $this->assertFalse($baru->fresh()->is_active);

        $this->post(route('admin.super-admin.tahun-ajaran.aktifkan', $baru->id), [
            'konfirmasi' => 1,
        ])->assertSessionHas('success');

        $this->assertTrue($baru->fresh()->is_active);
        $this->assertSame($tahunBaru, TahunAjaran::tahunAktif());
        $this->assertSame(1, TahunAjaran::where('is_active', true)->count());

        // Admin biasa tidak berhak mengakses pengaturan tahun ajaran.
        $admin = User::where('email', 'admin@mic.sch.id')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.super-admin.tahun-ajaran.index'))
            ->assertForbidden();
    }

    public function test_snapshot_tahun_penerimaan_pendaftaran_lama_tidak_berubah(): void
    {
        $tahunAwal = TahunAjaran::tahunAktif();

        $userLama = $this->calonMuridBaru();
        $this->actingAs($userLama)->get('/calon-murid/data-diri')->assertOk();

        $pendaftaranLama = $userLama->fresh()->calonMurid->latestPendaftaran;
        $this->assertSame($tahunAwal, $pendaftaranLama->tahun_penerimaan);

        // Tahun aktif berubah setelah pendaftaran lama dibuat.
        TahunAjaran::setAktif($tahunAwal + 1);

        $this->assertSame($tahunAwal, $pendaftaranLama->fresh()->tahun_penerimaan);
        $this->assertSame($tahunAwal + 1, TahunAjaran::tahunAktif());

        // Pendaftaran baru memakai tahun aktif yang baru.
        $userBaru = $this->calonMuridBaru();
        $this->actingAs($userBaru)->get('/calon-murid/data-diri')->assertOk();

        $pendaftaranBaru = $userBaru->fresh()->calonMurid->latestPendaftaran;
        $this->assertSame($tahunAwal + 1, $pendaftaranBaru->tahun_penerimaan);

        $this->assertStringStartsWith(
            'PSB-'.($tahunAwal + 1).'-',
            Pendaftaran::generateNomorPendaftaran()
        );
    }

    public function test_laporan_dapat_difilter_berdasarkan_tahun_penerimaan(): void
    {
        $tahun = TahunAjaran::tahunAktif();

        $buatPendaftaran = function (string $nama, int $tahunPenerimaan): void {
            $user = $this->calonMuridBaru();
            $calonMurid = CalonMurid::create([
                'user_id' => $user->id,
                'nama_lengkap' => $nama,
            ]);

            Pendaftaran::create([
                'calon_murid_id' => $calonMurid->id,
                'tahun_penerimaan' => $tahunPenerimaan,
                'status_pendaftaran' => 'Draft',
                'status_kelengkapan' => 'Belum Lengkap',
            ]);
        };

        $buatPendaftaran('Pendaftar Tahun Lama', $tahun - 1);
        $buatPendaftaran('Pendaftar Tahun Aktif', $tahun);

        $admin = User::where('email', 'admin@mic.sch.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.laporan.index', [
                'jenis' => 'pendaftaran',
                'tahun_penerimaan' => $tahun - 1,
            ]))
            ->assertOk()
            ->assertSee('Pendaftar Tahun Lama')
            ->assertDontSee('Pendaftar Tahun Aktif');

        // Header cetak mengikuti tahun yang dipilih, bukan config.
        $this->get(route('admin.laporan.cetak', [
            'jenis' => 'pendaftaran',
            'tahun_penerimaan' => $tahun - 1,
        ]))
            ->assertOk()
            ->assertSee('TAHUN PENERIMAAN: '.($tahun - 1));
    }

    public function test_otp_mengikuti_konfigurasi_kedaluwarsa_dan_sekali_pakai(): void
    {
        Mail::fake();
        config(['pmb.otp.expiry_minutes' => 7]);

        $this->post('/daftar', [
            'name' => 'Pemilik OTP',
            'email' => 'otp.konfigurasi@test.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'otp.konfigurasi@test.com')->firstOrFail();
        $kode = null;

        Mail::assertSent(EmailVerificationMail::class, function (EmailVerificationMail $mail) use (&$kode) {
            $kode = $mail->code;

            return true;
        });

        $this->assertNotNull($kode);
        $this->assertNotSame($kode, $user->verification_code);
        $this->assertTrue(Hash::check($kode, $user->verification_code));

        $sisaMenit = now()->diffInMinutes($user->verification_code_expires_at, false);
        $this->assertSame(7, (int) round($sisaMenit));

        $this->withSession(['verification_email' => $user->email])
            ->post('/email/verifikasi', ['code' => $kode])
            ->assertRedirect(route('calon-murid.dashboard'));

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->verification_code);
        $this->assertNull($user->verification_code_expires_at);
    }

    public function test_kirim_ulang_otp_dibatasi_cooldown_dan_tetap_terkirim_ke_email_akun(): void
    {
        Mail::fake();

        $this->post('/daftar', [
            'name' => 'Penerima Resend',
            'email' => 'resend.otp@test.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'resend.otp@test.com')->firstOrFail();

        Mail::assertSent(EmailVerificationMail::class, 1);

        // Pengiriman ulang langsung setelah registrasi ditolak cooldown.
        $this->withSession(['verification_email' => $user->email])
            ->post(route('verification.resend'))
            ->assertSessionHas('warning');

        Mail::assertSent(EmailVerificationMail::class, 1);

        // Setelah cooldown, kode baru dikirim ke email akun yang sama.
        $this->travel(config('pmb.otp.resend_cooldown_seconds') + 1)->seconds();

        $this->post(route('verification.resend'))
            ->assertSessionHas('success');

        Mail::assertSent(EmailVerificationMail::class, function (EmailVerificationMail $mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }
}
