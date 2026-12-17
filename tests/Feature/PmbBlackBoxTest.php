<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CalonMurid;
use App\Models\DokumenPersyaratan;
use App\Models\Notification;
use App\Models\OrangTuaWali;
use App\Models\Pendaftaran;
use App\Models\Seleksi;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Black-box test PMB MIC.
 *
 * 29 skenario pertama dipetakan 1:1 dengan daftar pengujian pada permintaan
 * perbaikan. Pengujian tambahan (30+) menjaga fitur keamanan lain yang juga
 * diminta pada bagian non-pengujian (activity log, ganti email, transisi
 * status, dan pembatasan percobaan login).
 */
class PmbBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    private static int $urutan = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();
        $this->seed();

        Storage::disk('local')->put('dokumen/test.pdf', "%PDF-1.4\n% test\n%%EOF");
    }

    // ---------------------------------------------------------------------
    // Helper penyiapan data
    // ---------------------------------------------------------------------

    private function buatCalonMurid(array $overrides = []): User
    {
        self::$urutan++;

        $user = User::factory()->create([
            'name' => 'Calon Santri '.self::$urutan,
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $calonMurid = CalonMurid::create(array_merge([
            'user_id' => $user->id,
            'nama_lengkap' => $user->name,
            'nisn' => (string) (1000000000 + self::$urutan),
            'nik' => (string) (3200000000000000 + self::$urutan),
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2013-06-15',
            'jenis_kelamin' => 'Laki-laki',
            'agama' => 'Islam',
            'no_hp' => '08123456'.str_pad((string) self::$urutan, 4, '0', STR_PAD_LEFT),
            'alamat' => 'Jl. Pengujian No. 1, Bandung',
            'asal_sekolah' => 'SD Negeri 1 Bandung',
            'jenjang_pendidikan_sebelumnya' => 'SD/MI',
        ], $overrides));

        OrangTuaWali::create([
            'calon_murid_id' => $calonMurid->id,
            'nama_ayah' => 'Ayah Penguji',
            'pekerjaan_ayah' => 'PNS',
            'no_hp_ayah' => '081200000001',
            'nama_ibu' => 'Ibu Penguji',
            'pekerjaan_ibu' => 'Ibu Rumah Tangga',
            'no_hp_ibu' => '081200000002',
        ]);

        Pendaftaran::create([
            'calon_murid_id' => $calonMurid->id,
            'status_pendaftaran' => 'Draft',
            'status_kelengkapan' => 'Belum Lengkap',
        ]);

        $user->setRelation('calonMurid', $calonMurid);

        return $user;
    }

    /**
     * Tahun penerimaan yang dipakai sebagai snapshot pada pendaftaran baru.
     */
    private function tahunPenerimaan(): int
    {
        return (int) config('pmb.tahun_penerimaan', (int) date('Y'));
    }

    /**
     * Tanggal lahir untuk usia tertentu berdasarkan rumus
     * Usia = Tahun Penerimaan - Tahun Lahir. Bulan dan tanggal sengaja
     * dipilih bervariasi agar pengujian membuktikan keduanya diabaikan.
     */
    private function tanggalLahirUntukUsia(int $usia): string
    {
        return ($this->tahunPenerimaan() - $usia).'-07-01';
    }

    private function dataDiri(User $user, array $overrides = []): array
    {
        $calonMurid = $user->calonMurid;

        return array_merge([
            'nama_lengkap' => $calonMurid->nama_lengkap,
            'nisn' => $calonMurid->nisn,
            'nik' => $calonMurid->nik,
            'tempat_lahir' => $calonMurid->tempat_lahir,
            'tanggal_lahir' => $calonMurid->tanggal_lahir->format('Y-m-d'),
            'jenis_kelamin' => $calonMurid->jenis_kelamin,
            'agama' => $calonMurid->agama,
            'no_hp' => $calonMurid->no_hp,
            'alamat' => $calonMurid->alamat,
            'asal_sekolah' => $calonMurid->asal_sekolah,
            'npsn' => $calonMurid->npsn ?? '20220001',
            'jenjang_pendidikan_sebelumnya' => $calonMurid->jenjang_pendidikan_sebelumnya,
            'bantuan_pendidikan' => $calonMurid->bantuan_pendidikan ?: ['tidak_ada'],
        ], $overrides);
    }

    private function siapkanPendaftaran(
        User $user,
        string $jalur = 'MTs MIC',
        string $status = 'Menunggu Verifikasi',
        bool $dokumenDisetujui = false,
        string $statusSeleksi = 'Belum Seleksi',
        ?float $nilai = null
    ): Pendaftaran {
        $pendaftaran = $user->calonMurid->latestPendaftaran;

        $pendaftaran->update([
            'nomor_pendaftaran' => Pendaftaran::generateNomorPendaftaran(),
            'tanggal_pendaftaran' => now(),
            'jalur_pendidikan' => $jalur,
            'status_pendaftaran' => $status,
            'status_kelengkapan' => match (true) {
                $dokumenDisetujui => 'Dokumen Lengkap',
                $status === 'Dokumen Belum Lengkap' => 'Perlu Perbaikan',
                default => 'Menunggu Verifikasi',
            },
        ]);

        foreach (Pendaftaran::DOKUMEN_WAJIB as $jenis) {
            DokumenPersyaratan::create([
                'pendaftaran_id' => $pendaftaran->id,
                'jenis_dokumen' => $jenis,
                'nama_file' => strtolower(str_replace([' ', '/', '(', ')'], '_', $jenis)).'.pdf',
                'path_file' => 'dokumen/test.pdf',
                'tanggal_upload' => now(),
                'status_dokumen' => $dokumenDisetujui ? 'Disetujui' : 'Menunggu Verifikasi',
                'is_reupload_allowed' => false,
            ]);
        }

        if (! $pendaftaran->seleksi()->exists()) {
            Seleksi::create([
                'pendaftaran_id' => $pendaftaran->id,
                'nilai' => $nilai,
                'status_kelulusan' => $statusSeleksi,
            ]);
        } else {
            $pendaftaran->seleksi()->update([
                'nilai' => $nilai,
                'status_kelulusan' => $statusSeleksi,
            ]);
        }

        return $pendaftaran->fresh();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@mic.sch.id')->firstOrFail();
    }

    private function unggah(User $user, string $jenis = 'Pas Foto', string $nama = 'dokumen.pdf'): void
    {
        $payload = [
            'jenis_dokumen' => $jenis,
            'file_dokumen' => UploadedFile::fake()->create($nama, 100, 'application/pdf'),
        ];

        if ($jenis === 'Ijazah/SKL') {
            $payload['jenis_ijazah_skl'] = 'Ijazah';
        }

        $this->actingAs($user)->post('/calon-murid/dokumen/upload', $payload)
            ->assertSessionHas('success');
    }

    // =====================================================================
    // 1. Registrasi tanpa nomor WhatsApp
    // =====================================================================

    public function test_01_registrasi_tanpa_nomor_whatsapp(): void
    {
        $response = $this->post('/daftar', [
            'name' => 'Pendaftar Baru',
            'email' => 'pendaftar.baru@test.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'pendaftar.baru@test.com')->firstOrFail();

        $this->assertSame('calon_murid', $user->role);
        $this->assertNull($user->phone);
        $this->assertNull($user->email_verified_at);
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertDatabaseHas('calon_murids', ['user_id' => $user->id]);
        $this->assertDatabaseHas('pendaftarans', [
            'calon_murid_id' => $user->calonMurid->id,
            'status_pendaftaran' => 'Draft',
        ]);
    }

    // =====================================================================
    // 2. Registrasi dengan email yang sudah terdaftar
    // =====================================================================

    public function test_02_registrasi_dengan_email_sudah_terdaftar(): void
    {
        $this->post('/daftar', [
            'name' => 'Duplikat',
            'email' => 'fauzan@gmail.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', 'fauzan@gmail.com')->count());
    }

    // =====================================================================
    // 3. Verifikasi email dengan OTP salah atau kedaluwarsa
    // =====================================================================

    public function test_03_verifikasi_email_dengan_otp_salah_atau_kedaluwarsa(): void
    {
        $user = User::factory()->create([
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => null,
            'password' => Hash::make('password'),
        ]);

        $user->forceFill([
            'verification_code' => Hash::make('123456'),
            'verification_code_expires_at' => now()->addMinutes(15),
            'verification_attempts' => 0,
        ])->save();

        $this->withSession(['verification_email' => $user->email]);

        // OTP salah ditolak dan jumlah percobaan bertambah.
        $this->post('/email/verifikasi', ['code' => '000000'])
            ->assertSessionHas('error');

        $this->assertSame(1, $user->fresh()->verification_attempts);
        $this->assertNull($user->fresh()->email_verified_at);

        // OTP kedaluwarsa ditolak walaupun kodenya benar.
        $user->forceFill([
            'verification_code' => Hash::make('654321'),
            'verification_code_expires_at' => now()->subMinute(),
        ])->save();

        $this->post('/email/verifikasi', ['code' => '654321'])
            ->assertSessionHas('error');

        $this->assertNull($user->fresh()->email_verified_at);

        // OTP benar dan belum kedaluwarsa berhasil memverifikasi email.
        $user->forceFill([
            'verification_code' => Hash::make('111222'),
            'verification_code_expires_at' => now()->addMinutes(15),
            'verification_attempts' => 0,
        ])->save();

        $this->post('/email/verifikasi', ['code' => '111222'])
            ->assertRedirect(route('calon-murid.dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    // =====================================================================
    // 4. Login dengan akun yang tidak valid
    // =====================================================================

    public function test_04_login_dengan_akun_tidak_valid(): void
    {
        $user = $this->buatCalonMurid();

        // Email tidak terdaftar.
        $this->post('/login', [
            'email' => 'tidak.ada@test.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        // Password salah.
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password-salah',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(1, $user->fresh()->failed_login_attempts);

        // Akun belum verifikasi tidak diberi akses dashboard.
        $belumVerifikasi = User::factory()->create([
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => null,
            'password' => Hash::make('password'),
        ]);

        $this->post('/login', [
            'email' => $belumVerifikasi->email,
            'password' => 'password',
        ])->assertRedirect(route('verification.notice'));

        $this->assertGuest();
    }

    // =====================================================================
    // 5. Validasi NISN dan NIK
    // =====================================================================

    public function test_05_validasi_nisn_dan_nik(): void
    {
        $user = $this->buatCalonMurid();
        $lain = $this->buatCalonMurid();

        // NISN bukan 10 digit.
        $this->actingAs($user)->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'nisn' => '123456789',
        ]))->assertSessionHasErrors('nisn');

        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'nisn' => '12345678901',
        ]))->assertSessionHasErrors('nisn');

        // NIK bukan 16 digit.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'nik' => '320100000000000',
        ]))->assertSessionHasErrors('nik');

        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'nik' => '32010000000000001',
        ]))->assertSessionHasErrors('nik');

        // NISN/NIK milik pendaftar lain.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'nisn' => $lain->calonMurid->nisn,
        ]))->assertSessionHasErrors('nisn');

        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'nik' => $lain->calonMurid->nik,
        ]))->assertSessionHasErrors('nik');

        // Data valid diterima.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('calon_murids', [
            'id' => $user->calonMurid->id,
            'nisn' => $user->calonMurid->nisn,
            'nik' => $user->calonMurid->nik,
        ]);
    }

    // =====================================================================
    // 6. Validasi tanggal lahir
    // =====================================================================

    public function test_06_validasi_tanggal_lahir(): void
    {
        $user = $this->buatCalonMurid();

        // Tanggal lahir di masa depan ditolak.
        $this->actingAs($user)->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'tanggal_lahir' => now()->addDay()->format('Y-m-d'),
        ]))->assertSessionHasErrors('tanggal_lahir');

        // Kolom wajib lain juga harus diisi.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'tanggal_lahir' => '',
        ]))->assertSessionHasErrors('tanggal_lahir');

        // Tanggal lahir valid diterima.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'tanggal_lahir' => '2013-06-15',
        ]))->assertSessionHas('success');

        $this->assertSame('2013-06-15', $user->calonMurid->fresh()->tanggal_lahir->format('Y-m-d'));
    }

    // =====================================================================
    // 7-10. Batas usia MTs MIC (12-15 tahun)
    // =====================================================================

    public function test_07_usia_mts_di_bawah_12_tahun(): void
    {
        $user = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(11),
        ]);

        $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MTs MIC',
        ])->assertSessionHas('error');

        $this->assertNull($user->calonMurid->latestPendaftaran->fresh()->jalur_pendidikan);
    }

    public function test_08_usia_mts_tepat_12_tahun(): void
    {
        $user = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(12),
        ]);

        $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MTs MIC',
        ])->assertSessionHas('success');

        $this->assertSame('MTs MIC', $user->calonMurid->latestPendaftaran->fresh()->jalur_pendidikan);
    }

    public function test_09_usia_mts_tepat_15_tahun(): void
    {
        $user = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(15),
        ]);

        $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MTs MIC',
        ])->assertSessionHas('success');

        $mts = $user->calonMurid->validasiUsiaUntukJalur('MTs MIC');
        $ma = $user->calonMurid->validasiUsiaUntukJalur('MA MIC');

        $this->assertTrue($mts['valid'], $mts['pesan']);
        $this->assertTrue($ma['valid'], 'Usia 15 tahun seharusnya juga memenuhi rentang MA MIC.');
    }

    public function test_10_usia_mts_di_atas_15_tahun(): void
    {
        $user = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(16),
        ]);

        $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MTs MIC',
        ])->assertSessionHas('error');

        $this->assertNull($user->calonMurid->latestPendaftaran->fresh()->jalur_pendidikan);
    }

    // =====================================================================
    // 11-14. Batas usia MA MIC (15-21 tahun)
    // =====================================================================

    public function test_11_usia_ma_di_bawah_15_tahun(): void
    {
        $user = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(14),
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MA MIC',
        ])->assertSessionHas('error');

        $this->assertNull($user->calonMurid->latestPendaftaran->fresh()->jalur_pendidikan);
    }

    public function test_12_usia_ma_tepat_15_tahun(): void
    {
        $user = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(15),
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MA MIC',
        ])->assertSessionHas('success');

        $this->assertSame('MA MIC', $user->calonMurid->latestPendaftaran->fresh()->jalur_pendidikan);
        $this->assertTrue($user->calonMurid->validasiUsiaUntukJalur('MTs MIC')['valid']);
    }

    public function test_13_usia_ma_tepat_21_tahun(): void
    {
        $user = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(21),
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MA MIC',
        ])->assertSessionHas('success');

        $this->assertSame('MA MIC', $user->calonMurid->latestPendaftaran->fresh()->jalur_pendidikan);
    }

    public function test_14_usia_ma_di_atas_21_tahun(): void
    {
        $user = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(22),
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MA MIC',
        ])->assertSessionHas('error');

        $this->assertNull($user->calonMurid->latestPendaftaran->fresh()->jalur_pendidikan);
    }

    // =====================================================================
    // 15. Tahfidz tetap dapat dipilih tanpa batasan usia
    // =====================================================================

    public function test_15_tahfidz_tetap_dapat_dipilih_tanpa_batasan_usia(): void
    {
        $this->assertNull(CalonMurid::batasUsiaJalur('Tahfidz MIC'));

        foreach ([5, 40] as $usia) {
            $user = $this->buatCalonMurid([
                'tanggal_lahir' => $this->tanggalLahirUntukUsia($usia),
                'jenjang_pendidikan_sebelumnya' => $usia >= 17 ? 'SMA/MA/SMK' : 'SD/MI',
            ]);

            $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
                'jalur_pendidikan' => 'Tahfidz MIC',
            ])->assertSessionHas('success');

            $this->assertSame(
                'Tahfidz MIC',
                $user->calonMurid->latestPendaftaran->fresh()->jalur_pendidikan
            );
            $this->assertTrue($user->calonMurid->validasiUsiaUntukJalur('Tahfidz MIC')['valid']);
        }
    }

    public function test_15b_tahfidz_tetap_dapat_dipilih_meskipun_bulan_tanggal_lahir_berbeda(): void
    {
        $tahun = $this->tahunPenerimaan();

        // Bulan dan tanggal lahir tidak dipakai sebagai acuan, sehingga jalur
        // Tahfidz tetap terbuka tanpa memandang tanggal lahir.
        $akhirTahun = $this->buatCalonMurid([
            'tanggal_lahir' => ($tahun - 40).'-12-31',
            'jenjang_pendidikan_sebelumnya' => 'Lainnya',
        ]);

        $hasil = $akhirTahun->calonMurid->validasiUsiaUntukJalur('Tahfidz MIC');

        $this->assertTrue($hasil['valid'], $hasil['pesan']);
        $this->assertSame('tanpa_batas', $hasil['status']);

        $this->actingAs($akhirTahun)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'Tahfidz MIC',
        ])->assertSessionHas('success');

        // Tanggal lahir kosong pun tidak boleh menjadi "batas usia" bagi Tahfidz.
        $tanpaTanggalLahir = $this->buatCalonMurid([
            'tanggal_lahir' => null,
            'jenjang_pendidikan_sebelumnya' => 'SD/MI',
        ]);

        $hasilKosong = $tanpaTanggalLahir->calonMurid->validasiUsiaUntukJalur('Tahfidz MIC');

        $this->assertTrue($hasilKosong['valid'], $hasilKosong['pesan']);
        $this->assertSame('tanpa_batas', $hasilKosong['status']);

        $this->actingAs($tanpaTanggalLahir)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'Tahfidz MIC',
        ])->assertSessionHas('success');
    }

    public function test_15c_bulan_dan_tanggal_lahir_tidak_mengubah_batas_usia(): void
    {
        $tahun = $this->tahunPenerimaan();

        foreach ([($tahun - 11).'-01-01', ($tahun - 11).'-12-31'] as $tanggalLahir) {
            $user = $this->buatCalonMurid([
                'tanggal_lahir' => $tanggalLahir,
                'jenjang_pendidikan_sebelumnya' => 'SD/MI',
            ]);

            $hasil = $user->calonMurid->validasiUsiaUntukJalur('MTs MIC', $tahun);

            $this->assertFalse($hasil['valid']);
            $this->assertSame('di_bawah_minimum', $hasil['status']);
            $this->assertSame(11, $hasil['usia_tahun']);
            $this->assertStringContainsString('belum memenuhi batas', $hasil['pesan']);
        }

        $user = $this->buatCalonMurid([
            'tanggal_lahir' => ($tahun - 11).'-12-31',
            'jenjang_pendidikan_sebelumnya' => 'SD/MI',
        ]);

        $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MTs MIC',
        ])->assertSessionHas('error');
    }

    // =====================================================================
    // 16. Perhitungan usia berdasarkan selisih tahun penerimaan dan tahun lahir
    // =====================================================================

    public function test_16_perhitungan_usia_menggunakan_selisih_tahun_tanpa_bulan_dan_tanggal(): void
    {
        $tahun = $this->tahunPenerimaan();

        // Dua tanggal lahir berbeda bulan/tanggal pada tahun yang sama harus
        // menghasilkan usia yang sama: Usia = Tahun Penerimaan - Tahun Lahir.
        $awalTahun = $this->buatCalonMurid([
            'tanggal_lahir' => ($tahun - 15).'-01-01',
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);
        $akhirTahun = $this->buatCalonMurid([
            'tanggal_lahir' => ($tahun - 15).'-12-31',
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        $this->assertSame(15, $awalTahun->calonMurid->usiaPadaTahunPenerimaan($tahun));
        $this->assertSame(15, $akhirTahun->calonMurid->usiaPadaTahunPenerimaan($tahun));

        foreach ([$awalTahun, $akhirTahun] as $user) {
            $this->actingAs($user)->post('/calon-murid/pendaftaran/simpan-jalur', [
                'jalur_pendidikan' => 'MA MIC',
            ])->assertSessionHas('success');
        }
    }

    // =====================================================================
    // 17. Validasi kesesuaian ijazah dengan jenjang pendidikan
    // =====================================================================

    public function test_17_validasi_kesesuaian_ijazah_dengan_jenjang_pendidikan(): void
    {
        // SD/MI -> MTs MIC diterima.
        $lulusanSd = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(13),
            'jenjang_pendidikan_sebelumnya' => 'SD/MI',
        ]);

        $this->actingAs($lulusanSd)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MTs MIC',
        ])->assertSessionHas('success');

        // SMP/MTs -> MA MIC diterima.
        $lulusanSmp = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(16),
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        $this->actingAs($lulusanSmp)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MA MIC',
        ])->assertSessionHas('success');

        // SD/MI -> MA MIC ditolak disertai alasan.
        $salahJenjang = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(16),
            'jenjang_pendidikan_sebelumnya' => 'SD/MI',
        ]);

        $response = $this->actingAs($salahJenjang)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MA MIC',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('MA MIC', (string) session('error'));
        $this->assertStringContainsString('SMP/MTs', (string) session('error'));
        $this->assertNull($salahJenjang->calonMurid->latestPendaftaran->fresh()->jalur_pendidikan);

        // SMP/MTs -> MTs MIC ditolak.
        $this->actingAs($lulusanSmp)->post('/calon-murid/pendaftaran/simpan-jalur', [
            'jalur_pendidikan' => 'MTs MIC',
        ])->assertSessionHas('error');
    }

    public function test_17b_kartu_jalur_memakai_validasi_usia_dan_jenjang_sekaligus(): void
    {
        // Usia 13 tahun memenuhi usia MTs, tetapi lulusan SMP/MTs tidak
        // memenuhi syarat jenjang MTs. Kartu MTs harus tetap tidak aktif.
        $user = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(13),
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        $response = $this->actingAs($user)->get('/calon-murid/pendaftaran');

        $response->assertOk();
        $response->assertSee("selectJalur('MTs MIC', false", false);
        $response->assertSee("selectJalur('MA MIC', false", false);
        $response->assertSee("selectJalur('Tahfidz MIC', true", false);
    }

    // =====================================================================
    // 18. Pengunggahan dokumen dengan format benar dan salah
    // =====================================================================

    public function test_18_unggah_dokumen_format_benar_dan_salah(): void
    {
        $user = $this->buatCalonMurid();
        $this->actingAs($user);

        $pendaftaran = $user->calonMurid->latestPendaftaran;
        $jumlahAwal = $pendaftaran->dokumenPersyaratans()->count();

        // Format salah (TXT) ditolak dan tidak tersimpan.
        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Pas Foto',
            'file_dokumen' => UploadedFile::fake()->create('dokumen.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('file_dokumen');

        $this->assertSame($jumlahAwal, $pendaftaran->dokumenPersyaratans()->count());

        // Format benar (PDF) diterima.
        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Pas Foto',
            'file_dokumen' => UploadedFile::fake()->create('pas-foto.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $dokumen = $pendaftaran->dokumenPersyaratans()
            ->where('jenis_dokumen', 'Pas Foto')
            ->firstOrFail();

        $this->assertSame('Menunggu Verifikasi', $dokumen->status_dokumen);
        Storage::disk('local')->assertExists($dokumen->path_file);
    }

    // =====================================================================
    // 19. Pengunggahan dokumen yang melebihi batas ukuran
    // =====================================================================

    public function test_19_unggah_dokumen_melebihi_batas_ukuran(): void
    {
        $user = $this->buatCalonMurid();
        $this->actingAs($user);

        $pendaftaran = $user->calonMurid->latestPendaftaran;

        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Akta Kelahiran',
            'file_dokumen' => UploadedFile::fake()->create('akta-besar.pdf', 3073, 'application/pdf'),
        ])->assertSessionHasErrors('file_dokumen');

        $this->assertFalse(
            $pendaftaran->dokumenPersyaratans()
                ->where('jenis_dokumen', 'Akta Kelahiran')
                ->exists()
        );

        // File tepat di batas 3 MB tetap diterima.
        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Akta Kelahiran',
            'file_dokumen' => UploadedFile::fake()->create('akta-pas.pdf', 3072, 'application/pdf'),
        ])->assertSessionHas('success');
    }

    // =====================================================================
    // 20. Penguncian dokumen setelah diunggah
    // =====================================================================

    public function test_20_penguncian_dokumen_setelah_diunggah(): void
    {
        $user = $this->buatCalonMurid();
        $this->unggah($user, 'Pas Foto', 'foto.pdf');

        $dokumen = $user->calonMurid->latestPendaftaran->dokumenPersyaratans()
            ->where('jenis_dokumen', 'Pas Foto')
            ->firstOrFail();

        $this->assertTrue($dokumen->isLocked());
        $this->assertFalse((bool) $dokumen->is_reupload_allowed);
        $this->assertSame('Menunggu Verifikasi', $dokumen->status_dokumen);

        // File disimpan pada disk privat, bukan disk publik.
        Storage::disk('local')->assertExists($dokumen->path_file);
        Storage::disk('public')->assertMissing($dokumen->path_file);

        $pathAwal = $dokumen->path_file;

        // Unggah ulang tanpa izin admin ditolak dan file lama tidak berubah.
        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Pas Foto',
            'file_dokumen' => UploadedFile::fake()->create('foto-baru.pdf', 100, 'application/pdf'),
            'is_reupload_allowed' => true,
        ])->assertSessionHas('error');

        $dokumen->refresh();
        $this->assertSame($pathAwal, $dokumen->path_file);
        $this->assertTrue($dokumen->isLocked());

        $this->assertDatabaseHas('dokumen_histories', [
            'dokumen_persyaratan_id' => $dokumen->id,
            'aksi' => 'unggah_awal',
        ]);
    }

    // =====================================================================
    // 21. Pembukaan akses unggah ulang oleh admin
    // =====================================================================

    public function test_21_pembukaan_akses_unggah_ulang_oleh_admin(): void
    {
        $user = $this->buatCalonMurid();
        $this->unggah($user, 'Pas Foto', 'foto.pdf');
        $this->unggah($user, 'Akta Kelahiran', 'akta.pdf');

        $pendaftaran = $user->calonMurid->latestPendaftaran;
        $foto = $pendaftaran->dokumenPersyaratans()->where('jenis_dokumen', 'Pas Foto')->firstOrFail();
        $akta = $pendaftaran->dokumenPersyaratans()->where('jenis_dokumen', 'Akta Kelahiran')->firstOrFail();

        $admin = $this->admin();

        // Admin menolak satu dokumen dan membuka akses unggah ulang khusus dokumen itu.
        $this->actingAs($admin)->post(route('admin.dokumen.tolak', $foto->id), [
            'alasan_penolakan' => 'Foto buram, silakan unggah ulang.',
        ])->assertSessionHas('warning');

        $this->assertFalse($foto->fresh()->isLocked());
        $this->assertTrue((bool) $foto->fresh()->is_reupload_allowed);
        $this->assertTrue($akta->fresh()->isLocked());

        $this->assertDatabaseHas('dokumen_histories', [
            'dokumen_persyaratan_id' => $foto->id,
            'aksi' => 'ditolak',
        ]);

        // Siswa tidak dapat membuka penguncian dokumen lain lewat endpoint admin.
        $this->actingAs($user)->post(route('admin.dokumen.buka-akses', $akta->id), [
            'catatan_admin' => 'Coba buka sendiri.',
        ])->assertRedirect(route('calon-murid.dashboard'))
            ->assertSessionHas('error');

        $this->assertTrue($akta->fresh()->isLocked());
        $this->assertFalse((bool) $akta->fresh()->is_reupload_allowed);

        // Setelah unggah ulang, dokumen terkunci kembali.
        $pathLama = $foto->fresh()->path_file;

        $this->actingAs($user)->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Pas Foto',
            'file_dokumen' => UploadedFile::fake()->create('foto-baru.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $foto->refresh();
        $this->assertTrue($foto->isLocked());
        $this->assertFalse((bool) $foto->is_reupload_allowed);
        $this->assertSame('Menunggu Verifikasi', $foto->status_dokumen);
        $this->assertNotSame($pathLama, $foto->path_file);

        $this->assertDatabaseHas('dokumen_histories', [
            'dokumen_persyaratan_id' => $foto->id,
            'aksi' => 'unggah_ulang',
        ]);
    }

    // =====================================================================
    // 22. Pencegahan akses dokumen tanpa izin
    // =====================================================================

    public function test_22_pencegahan_akses_dokumen_tanpa_izin(): void
    {
        $pemilik = $this->buatCalonMurid();
        $lain = $this->buatCalonMurid();

        $dokumen = $this->siapkanPendaftaran($pemilik)->dokumenPersyaratans()->firstOrFail();
        $dokumenOrangLain = $this->siapkanPendaftaran($lain)->dokumenPersyaratans()->firstOrFail();

        // Tamu harus login.
        auth()->logout();
        $this->get(route('dokumen.lihat', $dokumen->id))->assertRedirect(route('login'));

        // Pemilik boleh melihat dan mengunduh dokumennya sendiri.
        $this->actingAs($pemilik)->get(route('dokumen.lihat', $dokumen->id))->assertOk();
        $this->get(route('dokumen.unduh', $dokumen->id))->assertOk();

        // Siswa lain tidak boleh melihat/mengunduh dokumen milik orang lain.
        $this->actingAs($lain)->get(route('dokumen.lihat', $dokumen->id))->assertForbidden();
        $this->get(route('dokumen.unduh', $dokumen->id))->assertForbidden();

        $this->actingAs($pemilik)->get(route('dokumen.lihat', $dokumenOrangLain->id))->assertForbidden();

        // Admin dan kepala sekolah memiliki hak akses.
        $this->actingAs($this->admin())->get(route('dokumen.lihat', $dokumen->id))->assertOk();

        $kepsek = User::where('role', 'kepala_sekolah')->firstOrFail();
        $this->actingAs($kepsek)->get(route('dokumen.unduh', $dokumen->id))->assertOk();
    }

    // =====================================================================
    // 23. Pencegahan pengiriman formulir yang belum lengkap
    // =====================================================================

    public function test_23_pencegahan_pengiriman_formulir_belum_lengkap(): void
    {
        $user = $this->buatCalonMurid();
        $this->actingAs($user);

        // Data diri belum lengkap tidak dapat disimpan.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'alamat' => '',
        ]))->assertSessionHasErrors('alamat');

        // Data diri lengkap, tetapi dokumen baru 3 dari 5 -> submit ditolak.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user))->assertSessionHas('success');
        $this->post('/calon-murid/pendaftaran/simpan-jalur', ['jalur_pendidikan' => 'MTs MIC'])
            ->assertSessionHas('success');

        foreach (array_slice(Pendaftaran::DOKUMEN_WAJIB, 0, 3) as $jenis) {
            $this->unggah($user, $jenis);
        }

        $this->post('/calon-murid/pendaftaran/submit')
            ->assertRedirect(route('calon-murid.pendaftaran'))
            ->assertSessionHas('error');

        $this->assertNull($user->calonMurid->latestPendaftaran->fresh()->nomor_pendaftaran);

        // Data orang tua/wali belum lengkap juga mencegah submit.
        $tanpaOrangTua = $this->buatCalonMurid();
        $tanpaOrangTua->calonMurid->orangTuaWali->update([
            'nama_ayah' => null,
            'pekerjaan_ayah' => null,
            'no_hp_ayah' => null,
            'nama_ibu' => null,
            'pekerjaan_ibu' => null,
            'no_hp_ibu' => null,
        ]);

        $this->actingAs($tanpaOrangTua)
            ->post('/calon-murid/data-diri', $this->dataDiri($tanpaOrangTua))
            ->assertSessionHas('success');

        $this->post('/calon-murid/pendaftaran/simpan-jalur', ['jalur_pendidikan' => 'MTs MIC'])
            ->assertSessionHas('success');

        foreach (Pendaftaran::DOKUMEN_WAJIB as $jenis) {
            $this->unggah($tanpaOrangTua, $jenis);
        }

        $this->post('/calon-murid/pendaftaran/submit')->assertSessionHas('error');

        $this->assertNull($tanpaOrangTua->calonMurid->latestPendaftaran->fresh()->nomor_pendaftaran);
    }

    // =====================================================================
    // 24. Pencegahan nomor pendaftaran ganda
    // =====================================================================

    public function test_24_pencegahan_nomor_pendaftaran_ganda(): void
    {
        $userA = $this->buatCalonMurid(['nama_lengkap' => 'Pendaftar A']);
        $userB = $this->buatCalonMurid(['nama_lengkap' => 'Pendaftar B']);

        foreach ([$userA, $userB] as $user) {
            $this->actingAs($user)
                ->post('/calon-murid/data-diri', $this->dataDiri($user))
                ->assertSessionHas('success');

            $this->post('/calon-murid/pendaftaran/simpan-jalur', ['jalur_pendidikan' => 'MTs MIC'])
                ->assertSessionHas('success');

            foreach (Pendaftaran::DOKUMEN_WAJIB as $jenis) {
                $this->unggah($user, $jenis);
            }

            $this->post('/calon-murid/pendaftaran/submit')
                ->assertRedirect(route('calon-murid.ringkasan'))
                ->assertSessionHas('success');
        }

        $nomorA = $userA->calonMurid->latestPendaftaran->fresh()->nomor_pendaftaran;
        $nomorB = $userB->calonMurid->latestPendaftaran->fresh()->nomor_pendaftaran;

        $this->assertNotNull($nomorA);
        $this->assertNotNull($nomorB);
        $this->assertNotSame($nomorA, $nomorB);
        $this->assertMatchesRegularExpression('/^PSB-\d{4}-\d{3,}$/', $nomorA);
        $this->assertSame(2, Pendaftaran::whereIn('nomor_pendaftaran', [$nomorA, $nomorB])->count());

        // Submit ulang tidak membuat nomor baru.
        $this->actingAs($userA)->post('/calon-murid/pendaftaran/submit')
            ->assertRedirect(route('calon-murid.ringkasan'))
            ->assertSessionHas('warning');

        $this->assertSame($nomorA, $userA->calonMurid->latestPendaftaran->fresh()->nomor_pendaftaran);

        // Database menolak nomor yang sama (unique index).
        $gagal = false;

        try {
            Pendaftaran::create([
                'calon_murid_id' => $userB->calonMurid->id,
                'nomor_pendaftaran' => $nomorA,
                'tanggal_pendaftaran' => now(),
                'jalur_pendidikan' => 'MTs MIC',
                'status_pendaftaran' => 'Menunggu Verifikasi',
                'status_kelengkapan' => 'Menunggu Verifikasi',
            ]);
        } catch (QueryException $e) {
            $gagal = true;
        }

        $this->assertTrue($gagal, 'Nomor pendaftaran ganda seharusnya ditolak oleh unique index.');
        $this->assertSame(1, Pendaftaran::where('nomor_pendaftaran', $nomorA)->count());
    }

    // =====================================================================
    // 25. Pencegahan seleksi sebelum dokumen terverifikasi
    // =====================================================================

    public function test_25_pencegahan_seleksi_sebelum_dokumen_terverifikasi(): void
    {
        $user = $this->buatCalonMurid();
        $pendaftaran = $this->siapkanPendaftaran($user, 'MTs MIC', 'Menunggu Verifikasi', false);

        $admin = $this->admin();

        // Tidak boleh lanjut ke seleksi.
        $this->actingAs($admin)
            ->post(route('admin.pendaftaran.lanjut-seleksi', $pendaftaran->id))
            ->assertSessionHas('error');

        $this->assertSame('Menunggu Verifikasi', $pendaftaran->fresh()->status_pendaftaran);

        // Tidak boleh menetapkan hasil sebelum dokumen terverifikasi.
        $this->post(route('admin.seleksi.update', $pendaftaran->seleksi->id), [
            'nilai' => 80,
            'status_kelulusan' => 'Diterima',
        ])->assertSessionHas('error');

        $this->assertSame('Belum Seleksi', $pendaftaran->seleksi->fresh()->status_kelulusan);

        // Setelah seluruh dokumen disetujui, seleksi dapat dilanjutkan.
        foreach ($pendaftaran->dokumenPersyaratans()->orderBy('id')->get() as $dokumen) {
            $this->post(route('admin.dokumen.setujui', $dokumen->id))
                ->assertSessionHas('success');
        }

        $this->assertTrue($pendaftaran->fresh()->areAllDocumentsApproved());

        $this->post(route('admin.pendaftaran.lanjut-seleksi', $pendaftaran->id))
            ->assertSessionHas('success');

        $this->assertSame('Dalam Proses Seleksi', $pendaftaran->fresh()->status_pendaftaran);
    }

    // =====================================================================
    // 26. Validasi nilai seleksi
    // =====================================================================

    public function test_26_validasi_nilai_seleksi(): void
    {
        $user = $this->buatCalonMurid([
            'tanggal_lahir' => $this->tanggalLahirUntukUsia(16),
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        $pendaftaran = $this->siapkanPendaftaran(
            $user,
            'MA MIC',
            'Dalam Proses Seleksi',
            true,
            'Dalam Proses Seleksi'
        );

        $admin = $this->admin();
        $this->actingAs($admin);

        foreach ([101, -1, 'bukan-angka'] as $nilai) {
            $this->post(route('admin.seleksi.update', $pendaftaran->seleksi->id), [
                'nilai' => $nilai,
                'status_kelulusan' => 'Dalam Proses Seleksi',
            ])->assertSessionHasErrors('nilai');
        }

        // Batas bawah dan atas diterima.
        foreach ([0, 100] as $nilai) {
            $this->post(route('admin.seleksi.update', $pendaftaran->seleksi->id), [
                'nilai' => $nilai,
                'status_kelulusan' => 'Dalam Proses Seleksi',
            ])->assertSessionHas('success');

            $this->assertSame((float) $nilai, (float) $pendaftaran->seleksi->fresh()->nilai);
        }

        // Hasil Diterima/Ditolak wajib memiliki nilai.
        $this->post(route('admin.seleksi.update', $pendaftaran->seleksi->id), [
            'nilai' => '',
            'status_kelulusan' => 'Diterima',
        ])->assertSessionHasErrors('nilai');

        $this->assertSame('Dalam Proses Seleksi', $pendaftaran->fresh()->status_pendaftaran);
    }

    // =====================================================================
    // 27. Hak akses Admin dan Super Admin
    // =====================================================================

    public function test_27_hak_akses_admin_dan_super_admin(): void
    {
        $calon = $this->buatCalonMurid();
        $admin = $this->admin();
        $superAdmin = User::where('email', 'superadmin@mic.sch.id')->firstOrFail();
        $kepsek = User::where('role', 'kepala_sekolah')->firstOrFail();

        // Calon murid tidak boleh masuk area admin (dialihkan dengan pesan error).
        $this->actingAs($calon)->get('/admin/dashboard')
            ->assertRedirect(route('calon-murid.dashboard'))
            ->assertSessionHas('error');

        // Admin biasa dapat mengakses dashboard admin.
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        // Admin biasa tidak boleh mengakses fitur khusus Super Admin.
        $this->get('/admin/super-admin/akun-admin')->assertForbidden();

        // Super Admin dapat mengakses fitur khusus.
        $this->actingAs($superAdmin)->get('/admin/super-admin/akun-admin')->assertOk();

        // Kepala sekolah tidak boleh masuk area admin (dialihkan dengan pesan error).
        $this->actingAs($kepsek)->get('/admin/dashboard')
            ->assertRedirect(route('kepala-sekolah.dashboard'))
            ->assertSessionHas('error');

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($admin->isSuperAdmin());
        $this->assertTrue(Hash::check(env('ADMIN_PASSWORD', 'Admin#PMB2026!'), $admin->password));
    }

    // =====================================================================
    // 28. Pengujian laporan dan ekspor PDF
    // =====================================================================

    public function test_28_laporan_dan_ekspor_pdf(): void
    {
        $lolos = $this->buatCalonMurid(['nama_lengkap' => 'Santri MTs Lolos']);
        $gagal = $this->buatCalonMurid([
            'nama_lengkap' => 'Santri MA Gagal',
            'tanggal_lahir' => '2010-06-15',
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        $this->siapkanPendaftaran($lolos, 'MTs MIC', 'Selesai', true, 'Diterima', 88);
        $this->siapkanPendaftaran($gagal, 'MA MIC', 'Selesai', true, 'Ditolak', 50);

        $this->actingAs($this->admin());

        // Filter jalur, status, dan hasil seleksi.
        $laporan = $this->get(route('admin.laporan.index', [
            'jenis' => 'pendaftaran',
            'jalur_pendidikan' => 'MTs MIC',
            'status' => 'Selesai',
            'hasil_seleksi' => 'Diterima',
        ]));

        $laporan->assertOk()
            ->assertSee('Santri MTs Lolos')
            ->assertDontSee('Santri MA Gagal');

        // Tidak ada data ganda pada tabel laporan.
        $this->assertSame(1, substr_count($laporan->getContent(), 'Santri MTs Lolos'));

        // Rekapitulasi jumlah pendaftar, diterima, dan ditolak.
        $this->get(route('admin.laporan.index', ['jenis' => 'rekapitulasi']))
            ->assertOk()
            ->assertSee('TOTAL KESELURUHAN')
            ->assertSee('2 Orang')
            ->assertSee('1 Orang');

        // Ekspor PDF dibuat dari data database.
        $pdf = $this->get(route('admin.laporan.pdf', [
            'jenis' => 'hasil_seleksi',
            'jalur_pendidikan' => 'MA MIC',
            'status' => 'Selesai',
            'hasil_seleksi' => 'Ditolak',
        ]));

        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }

    // =====================================================================
    // 29. Pengujian notifikasi dan feedback sistem
    // =====================================================================

    public function test_29_notifikasi_dan_feedback_sistem(): void
    {
        // Feedback registrasi + notifikasi akun dibuat.
        $this->post('/daftar', [
            'name' => 'Pendaftar Notifikasi',
            'email' => 'notifikasi@test.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHas('success');

        $baru = User::where('email', 'notifikasi@test.com')->firstOrFail();

        $this->assertTrue(Notification::where('user_id', $baru->id)
            ->where('judul', 'Akun PMB Berhasil Dibuat')
            ->exists());

        // Feedback kesalahan validasi data diri.
        $user = $this->buatCalonMurid();
        $this->actingAs($user)->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'nisn' => '123',
        ]))->assertSessionHasErrors('nisn');

        // Notifikasi penolakan dokumen + feedback admin.
        $pendaftaran = $this->siapkanPendaftaran($user, 'MTs MIC', 'Menunggu Verifikasi', false);
        $dokumen = $pendaftaran->dokumenPersyaratans()->orderBy('id')->get();

        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.dokumen.tolak', $dokumen[0]->id), [
            'alasan_penolakan' => 'Dokumen tidak terbaca dengan jelas.',
        ])->assertSessionHas('warning');

        $this->assertTrue(Notification::where('user_id', $user->id)
            ->where('judul', 'like', 'Dokumen % Perlu Diperbaiki')
            ->exists());

        // Notifikasi seluruh dokumen disetujui.
        foreach ($dokumen as $doc) {
            $this->post(route('admin.dokumen.setujui', $doc->id))->assertSessionHas('success');
        }

        $this->assertTrue(Notification::where('user_id', $user->id)
            ->where('judul', 'Seluruh Dokumen Telah Diverifikasi & Disetujui')
            ->exists());

        // Notifikasi masuk tahap seleksi.
        $this->post(route('admin.pendaftaran.lanjut-seleksi', $pendaftaran->id))
            ->assertSessionHas('success');

        $this->assertTrue(Notification::where('user_id', $user->id)
            ->where('judul', 'Memasuki Tahap Seleksi PMB MIC')
            ->exists());

        // Notifikasi hasil seleksi.
        $this->post(route('admin.seleksi.update', $pendaftaran->seleksi->id), [
            'nilai' => 85,
            'status_kelulusan' => 'Diterima',
        ])->assertSessionHas('success');

        $this->assertTrue(Notification::where('user_id', $user->id)
            ->where('judul', 'Pengumuman Hasil Seleksi: Diterima')
            ->exists());

        // Halaman notifikasi siswa dapat menampilkan pesan.
        $this->actingAs($user)->get('/calon-murid/notifikasi')
            ->assertOk()
            ->assertSee('Pengumuman Hasil Seleksi');
    }

    // =====================================================================
    // Pengujian tambahan (fitur keamanan lain yang diminta)
    // =====================================================================

    public function test_30_activity_log_mencatat_pengguna_waktu_dan_jenis_perubahan(): void
    {
        $user = $this->buatCalonMurid();
        $pendaftaran = $this->siapkanPendaftaran($user, 'MTs MIC', 'Menunggu Verifikasi', false);

        $admin = $this->admin();
        $this->actingAs($admin);

        $dokumen = $pendaftaran->dokumenPersyaratans()->orderBy('id')->get();

        $this->post(route('admin.dokumen.tolak', $dokumen[0]->id), [
            'alasan_penolakan' => 'Dokumen tidak terbaca dengan jelas.',
        ])->assertSessionHas('warning');

        $this->post(route('admin.dokumen.buka-akses', $dokumen[1]->id), [
            'catatan_admin' => 'Silakan unggah ulang bagian yang kurang jelas.',
        ])->assertSessionHas('warning');

        foreach ($dokumen as $doc) {
            $this->post(route('admin.dokumen.setujui', $doc->id))->assertSessionHas('success');
        }

        $this->post(route('admin.pendaftaran.lanjut-seleksi', $pendaftaran->id))
            ->assertSessionHas('success');

        $this->post(route('admin.seleksi.update', $pendaftaran->seleksi->id), [
            'nilai' => 85.5,
            'status_kelulusan' => 'Diterima',
        ])->assertSessionHas('success');

        foreach ([
            'dokumen.ditolak',
            'dokumen.buka_unggah_ulang',
            'dokumen.disetujui',
            'pendaftaran.lanjut_seleksi',
            'seleksi.hasil_ditetapkan',
        ] as $aksi) {
            $log = ActivityLog::where('action', $aksi)->first();

            $this->assertNotNull($log, "Activity log '{$aksi}' tidak tercatat.");
            $this->assertSame($admin->id, $log->user_id);
            $this->assertNotNull($log->description);
            $this->assertNotNull($log->created_at);
        }
    }

    public function test_31_perubahan_email_wajib_password_dan_verifikasi_ulang(): void
    {
        $user = $this->buatCalonMurid();

        // Tanpa password saat ini ditolak.
        $this->actingAs($user)->post('/calon-murid/profil', [
            'name' => $user->name,
            'email' => 'email.tanpa.password@test.com',
        ])->assertSessionHasErrors('current_password');

        $this->assertSame($user->email, $user->fresh()->email);

        // Dengan password, email berubah dan wajib verifikasi ulang.
        $this->post('/calon-murid/profil', [
            'name' => $user->name,
            'email' => 'email.baru@test.com',
            'current_password' => 'password',
        ])->assertRedirect(route('verification.notice'));

        $user->refresh();

        $this->assertSame('email.baru@test.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->verification_code);
        $this->assertGuest();
    }

    public function test_32_transisi_status_di_luar_alur_ditolak(): void
    {
        $user = $this->buatCalonMurid();
        $pendaftaran = $this->siapkanPendaftaran($user, 'MTs MIC', 'Menunggu Verifikasi', false);

        $this->actingAs($this->admin())
            ->post(route('admin.pendaftaran.update', $pendaftaran->id), [
                'jalur_pendidikan' => 'MTs MIC',
                'status_pendaftaran' => 'Selesai',
                'status_kelengkapan' => 'Menunggu Verifikasi',
                'catatan' => 'Lompat status',
            ])->assertSessionHas('error');

        $this->assertSame('Menunggu Verifikasi', $pendaftaran->fresh()->status_pendaftaran);
    }

    public function test_33_pembatasan_percobaan_login_gagal(): void
    {
        $user = $this->buatCalonMurid();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'password-salah',
            ])->assertSessionHasErrors('email');
        }

        $user->refresh();

        $this->assertGreaterThanOrEqual(5, $user->failed_login_attempts);
        $this->assertNotNull($user->locked_until);
        $this->assertTrue($user->isLocked());

        // Password benar pun tetap ditolak selama akun terkunci.
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
