<?php

namespace Tests\Feature;

use App\Models\CalonMurid;
use App\Models\DokumenPersyaratan;
use App\Models\OrangTuaWali;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RevisiPmbTest extends TestCase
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

    private function buatCalonMurid(array $overrides = []): User
    {
        self::$urutan++;

        $user = User::factory()->create([
            'name' => 'Pendaftar Revisi '.self::$urutan,
            'email' => 'revisi'.self::$urutan.'@test.com',
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $calonMurid = CalonMurid::create(array_merge([
            'user_id' => $user->id,
            'nama_lengkap' => $user->name,
            'nisn' => (string) (2000000000 + self::$urutan),
            'nik' => (string) (3300000000000000 + self::$urutan),
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2013-06-15',
            'jenis_kelamin' => 'Laki-laki',
            'agama' => 'Islam',
            'no_hp' => '08123457'.str_pad((string) self::$urutan, 4, '0', STR_PAD_LEFT),
            'alamat' => 'Jl. Revisi No. 1, Bandung',
            'asal_sekolah' => 'SD Negeri 1 Bandung',
            'npsn' => '20220001',
            'jenjang_pendidikan_sebelumnya' => 'SD/MI',
            'bantuan_pendidikan' => ['tidak_ada'],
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
            'jalur_pendidikan' => 'MTs MIC',
            'status_pendaftaran' => 'Draft',
            'status_kelengkapan' => 'Belum Lengkap',
        ]);

        $user->setRelation('calonMurid', $calonMurid);

        return $user;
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
            'npsn' => $calonMurid->npsn,
            'jenjang_pendidikan_sebelumnya' => $calonMurid->jenjang_pendidikan_sebelumnya,
            'bantuan_pendidikan' => $calonMurid->bantuan_pendidikan ?: ['tidak_ada'],
            'bantuan_pendidikan_lainnya' => $calonMurid->bantuan_pendidikan_lainnya,
        ], $overrides);
    }

    private function unggah(User $user, string $jenis, ?string $jenisIjazah = null): void
    {
        $payload = [
            'jenis_dokumen' => $jenis,
            'file_dokumen' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ];

        if ($jenis === 'Ijazah/SKL') {
            $payload['jenis_ijazah_skl'] = $jenisIjazah ?? 'Ijazah';
        }

        $this->actingAs($user)->post('/calon-murid/dokumen/upload', $payload)
            ->assertSessionHas('success');
    }

    private function buatDokumenLengkap(Pendaftaran $pendaftaran, bool $denganJenisIjazah = true): void
    {
        foreach (Pendaftaran::DOKUMEN_WAJIB as $jenis) {
            DokumenPersyaratan::create([
                'pendaftaran_id' => $pendaftaran->id,
                'jenis_dokumen' => $jenis,
                'jenis_ijazah_skl' => $jenis === 'Ijazah/SKL' && $denganJenisIjazah ? 'Ijazah' : null,
                'nama_file' => strtolower(str_replace([' ', '/'], '_', $jenis)).'.pdf',
                'path_file' => 'dokumen/test.pdf',
                'tanggal_upload' => now(),
                'status_dokumen' => 'Disetujui',
                'is_reupload_allowed' => false,
            ]);
        }
    }

    public function test_npsn_wajib_8_digit_dan_tersimpan_sebagai_string(): void
    {
        $user = $this->buatCalonMurid();

        $this->actingAs($user)->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'npsn' => '',
        ]))->assertSessionHasErrors('npsn');

        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'npsn' => '1234567',
        ]))->assertSessionHasErrors('npsn');

        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'npsn' => '123456789',
        ]))->assertSessionHasErrors('npsn');

        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'npsn' => '12AB4567',
        ]))->assertSessionHasErrors(['npsn']);

        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'npsn' => '00123456',
        ]))->assertSessionHas('success');

        $calonMurid = $user->calonMurid->fresh();
        $this->assertSame('00123456', $calonMurid->npsn);
        $this->assertTrue($calonMurid->isDataLengkap());

        $this->get('/calon-murid/data-diri')
            ->assertOk()
            ->assertSee('NPSN Sekolah Asal')
            ->assertSee('value="00123456"', false);
    }

    public function test_bantuan_pendidikan_multi_pilih_lainnya_dan_tidak_ada(): void
    {
        $user = $this->buatCalonMurid();
        $this->actingAs($user);

        // Key tidak dikenal ditolak.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'bantuan_pendidikan' => ['tidak_valid'],
        ]))->assertSessionHasErrors('bantuan_pendidikan.0');

        // Tidak Ada / Umum tidak boleh digabung dengan pilihan lain.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'bantuan_pendidikan' => ['tidak_ada', 'kip_pip'],
        ]))->assertSessionHasErrors('bantuan_pendidikan');

        // Opsi Lainnya wajib memiliki keterangan.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'bantuan_pendidikan' => ['lainnya'],
            'bantuan_pendidikan_lainnya' => '   ',
        ]))->assertSessionHasErrors('bantuan_pendidikan_lainnya');

        $pilihan = [
            'kip_pip',
            'pkh_kks',
            'beasiswa_daerah',
            'beasiswa_yayasan',
            'lainnya',
        ];

        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'bantuan_pendidikan' => $pilihan,
            'bantuan_pendidikan_lainnya' => 'Beasiswa Baznas',
        ]))->assertSessionHas('success');

        $calonMurid = $user->calonMurid->fresh();
        $this->assertSame($pilihan, $calonMurid->bantuan_pendidikan);
        $this->assertSame('Beasiswa Baznas', $calonMurid->bantuan_pendidikan_lainnya);

        $display = $calonMurid->getBantuanPendidikanDisplay();
        $this->assertStringContainsString('KIP (Kartu Indonesia Pintar) / PIP', $display);
        $this->assertStringContainsString('PKH (Program Keluarga Harapan) / KKS (Kartu Keluarga Sejahtera)', $display);
        $this->assertStringContainsString('Beasiswa Pemerintah Daerah (contoh: Beasiswa Kaltim)', $display);
        $this->assertStringContainsString('Beasiswa Yayasan / Prestasi / Tahfidz', $display);
        $this->assertStringContainsString('Lainnya: Beasiswa Baznas', $display);

        // Pilihan tersimpan tampil kembali saat halaman dimuat ulang.
        $this->get('/calon-murid/data-diri')
            ->assertOk()
            ->assertSee('value="kip_pip" checked', false)
            ->assertSee('value="pkh_kks" checked', false)
            ->assertSee('value="beasiswa_daerah" checked', false)
            ->assertSee('value="beasiswa_yayasan" checked', false)
            ->assertSee('value="lainnya" checked', false)
            ->assertSee('Beasiswa Baznas');

        // Memilih Tidak Ada / Umum menghapus pilihan lain dan keterangan lainnya.
        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'bantuan_pendidikan' => ['tidak_ada'],
            'bantuan_pendidikan_lainnya' => 'Teks lama harus dibersihkan',
        ]))->assertSessionHas('success');

        $calonMurid->refresh();
        $this->assertSame(['tidak_ada'], $calonMurid->bantuan_pendidikan);
        $this->assertNull($calonMurid->bantuan_pendidikan_lainnya);
        $this->assertSame('Tidak Ada / Umum', $calonMurid->getBantuanPendidikanDisplay());

        // Key lama "tidak_memiliki" tetap dinormalisasi ke "tidak_ada".
        $this->post('/calon-murid/data-diri', $this->dataDiri($user, [
            'bantuan_pendidikan' => ['tidak_memiliki'],
        ]))->assertSessionHas('success');
        $this->assertSame(['tidak_ada'], $user->calonMurid->fresh()->bantuan_pendidikan);
    }

    public function test_ijazah_skl_wajib_jenis_dan_cukup_salah_satu(): void
    {
        $user = $this->buatCalonMurid();
        $this->actingAs($user);

        $file = UploadedFile::fake()->create('ijazah.pdf', 100, 'application/pdf');
        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Ijazah/SKL',
            'file_dokumen' => $file,
        ])->assertSessionHasErrors('jenis_ijazah_skl');

        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Ijazah/SKL',
            'jenis_ijazah_skl' => 'Lainnya',
            'file_dokumen' => UploadedFile::fake()->create('ijazah.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('jenis_ijazah_skl');

        $pendaftaran = $user->calonMurid->latestPendaftaran;

        $this->assertSame(0, $pendaftaran->dokumenPersyaratans()->where('jenis_dokumen', 'Ijazah/SKL')->count());

        // Unggah 4 dokumen lain terlebih dahulu.
        foreach (['Pas Foto', 'Akta Kelahiran', 'Kartu Keluarga (KK)', 'Nilai Rapor Terakhir'] as $jenis) {
            $this->unggah($user, $jenis);
        }

        $this->assertFalse($pendaftaran->fresh()->areAllRequiredDocumentsUploaded());

        // Cukup salah satu: SKL.
        $this->unggah($user, 'Ijazah/SKL', 'SKL');

        $ijazah = $pendaftaran->dokumenPersyaratans()->where('jenis_dokumen', 'Ijazah/SKL')->firstOrFail();
        $this->assertSame('SKL', $ijazah->jenis_ijazah_skl);
        $this->assertSame('Ijazah/SKL (SKL)', $ijazah->getLabelTampilan());
        $this->assertTrue($pendaftaran->fresh()->areAllRequiredDocumentsUploaded());

        // Dokumen yang sudah terunggah tetap terkunci; tidak perlu unggah jenis lain.
        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Ijazah/SKL',
            'jenis_ijazah_skl' => 'Ijazah',
            'file_dokumen' => UploadedFile::fake()->create('ijazah2.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('error');

        $this->assertSame(1, $pendaftaran->dokumenPersyaratans()->where('jenis_dokumen', 'Ijazah/SKL')->count());
    }

    public function test_data_lama_transkrip_nilai_dan_ijazah_skl_null_tetap_terbaca(): void
    {
        $user = $this->buatCalonMurid();
        $pendaftaran = $user->calonMurid->latestPendaftaran;

        foreach (['Pas Foto', 'Akta Kelahiran', 'Kartu Keluarga (KK)'] as $jenis) {
            DokumenPersyaratan::create([
                'pendaftaran_id' => $pendaftaran->id,
                'jenis_dokumen' => $jenis,
                'nama_file' => 'lama.pdf',
                'path_file' => 'dokumen/test.pdf',
                'tanggal_upload' => now(),
                'status_dokumen' => 'Disetujui',
            ]);
        }

        $ijazahLama = DokumenPersyaratan::create([
            'pendaftaran_id' => $pendaftaran->id,
            'jenis_dokumen' => 'Ijazah/SKL',
            'jenis_ijazah_skl' => null,
            'nama_file' => 'ijazah_lama.pdf',
            'path_file' => 'dokumen/test.pdf',
            'tanggal_upload' => now(),
            'status_dokumen' => 'Disetujui',
        ]);

        $transkripLama = DokumenPersyaratan::create([
            'pendaftaran_id' => $pendaftaran->id,
            'jenis_dokumen' => 'Transkrip Nilai',
            'nama_file' => 'transkrip_lama.pdf',
            'path_file' => 'dokumen/test.pdf',
            'tanggal_upload' => now(),
            'status_dokumen' => 'Disetujui',
        ]);

        $this->assertSame('Ijazah/SKL', $ijazahLama->getLabelTampilan());
        $this->assertSame('Nilai Rapor Terakhir', $transkripLama->getLabelTampilan());

        $this->assertTrue($pendaftaran->fresh()->areAllRequiredDocumentsUploaded());
        $this->assertTrue($pendaftaran->fresh()->areAllDocumentsApproved());

        $docs = $pendaftaran->dokumenPersyaratans()->get();
        $this->assertSame(
            $transkripLama->id,
            Pendaftaran::cariDokumen($docs, 'Nilai Rapor Terakhir')?->id
        );

        // Tampilan calon murid dan admin tidak lagi memakai label lama.
        $this->actingAs($user)->get('/calon-murid/dashboard')
            ->assertOk()
            ->assertSee('Nilai Rapor Terakhir')
            ->assertDontSee('Transkrip Nilai');

        $this->get('/calon-murid/dokumen')
            ->assertOk()
            ->assertSee('Nilai Rapor Terakhir')
            ->assertDontSee('Transkrip Nilai');

        $admin = User::where('email', 'admin@mic.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin/verifikasi-dokumen/'.$pendaftaran->id)
            ->assertOk()
            ->assertSee('Nilai Rapor Terakhir')
            ->assertDontSee('Transkrip Nilai');

        $this->get('/admin/pendaftaran/'.$pendaftaran->id)
            ->assertOk()
            ->assertSee('Nilai Rapor Terakhir')
            ->assertDontSee('Transkrip Nilai');

        $this->get('/admin/laporan?jenis=dokumen')
            ->assertOk()
            ->assertSee('Nilai Rapor Terakhir')
            ->assertDontSee('Transkrip Nilai');

        $this->get('/admin/laporan/cetak?jenis=dokumen')
            ->assertOk()
            ->assertSee('Nilai Rapor Terakhir')
            ->assertDontSee('Transkrip Nilai');
    }

    public function test_unggah_dengan_label_lama_transkrip_nilai_disimpan_sebagai_label_baru(): void
    {
        $user = $this->buatCalonMurid();
        $this->actingAs($user);

        $this->post('/calon-murid/dokumen/upload', [
            'jenis_dokumen' => 'Transkrip Nilai',
            'file_dokumen' => UploadedFile::fake()->create('rapor.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $dokumen = $user->calonMurid->latestPendaftaran->dokumenPersyaratans()
            ->where('jenis_dokumen', 'Nilai Rapor Terakhir')
            ->first();

        $this->assertNotNull($dokumen);
        $this->assertSame('Nilai Rapor Terakhir', $dokumen->getLabelTampilan());
    }

    public function test_tampilan_admin_kepala_sekolah_dan_laporan_menampilkan_data_revisi(): void
    {
        $user = $this->buatCalonMurid([
            'nama_lengkap' => 'Santri Revisi Lengkap',
            'npsn' => '20220099',
            'bantuan_pendidikan' => ['kip_pip', 'lainnya'],
            'bantuan_pendidikan_lainnya' => 'Beasiswa Kaltim',
        ]);
        $pendaftaran = $user->calonMurid->latestPendaftaran;
        $pendaftaran->update([
            'nomor_pendaftaran' => 'PSB-'.config('pmb.tahun_penerimaan').'-901',
            'tanggal_pendaftaran' => now(),
        ]);
        $this->buatDokumenLengkap($pendaftaran);

        $admin = User::where('email', 'admin@mic.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin/calon-murid/'.$user->calonMurid->id)
            ->assertOk()
            ->assertSee('20220099')
            ->assertSee('KIP (Kartu Indonesia Pintar) / PIP')
            ->assertSee('Lainnya: Beasiswa Kaltim');

        $this->get('/admin/pendaftaran/'.$pendaftaran->id)
            ->assertOk()
            ->assertSee('20220099')
            ->assertSee('KIP (Kartu Indonesia Pintar) / PIP')
            ->assertSee('Lainnya: Beasiswa Kaltim');

        $this->get('/admin/verifikasi-dokumen/'.$pendaftaran->id)
            ->assertOk()
            ->assertSee('20220099')
            ->assertSee('KIP (Kartu Indonesia Pintar) / PIP')
            ->assertSee('Ijazah/SKL (Ijazah)');

        $this->get('/admin/laporan?jenis=calon_murid')
            ->assertOk()
            ->assertSee('20220099')
            ->assertSee('KIP (Kartu Indonesia Pintar) / PIP');

        $this->get('/admin/laporan/cetak?jenis=calon_murid')
            ->assertOk()
            ->assertSee('20220099')
            ->assertSee('KIP (Kartu Indonesia Pintar) / PIP');

        $this->get('/admin/laporan?jenis=dokumen')
            ->assertOk()
            ->assertSee('Ijazah/SKL (Ijazah)')
            ->assertSee('Nilai Rapor Terakhir');

        $this->get('/admin/laporan/pdf?jenis=calon_murid')->assertOk();
        $this->get('/admin/laporan/pdf?jenis=dokumen')->assertOk();

        $kepsek = User::where('email', 'kepsek@mic.sch.id')->firstOrFail();
        $this->actingAs($kepsek);

        $this->get('/kepala-sekolah/laporan?jenis=calon_murid')
            ->assertOk()
            ->assertSee('20220099')
            ->assertSee('Bantuan Pendidikan');

        $this->get('/kepala-sekolah/laporan/cetak?jenis=calon_murid')
            ->assertOk()
            ->assertSee('20220099')
            ->assertSee('Bantuan Pendidikan');

        $this->get('/kepala-sekolah/laporan/pdf?jenis=calon_murid')->assertOk();
    }
}
