<?php

namespace Tests\Feature;

use App\Models\CalonMurid;
use App\Models\Pendaftaran;
use App\Models\Seleksi;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Menguji laporan Kepala Sekolah: filter tahun ajaran, rentang tanggal,
 * rekapitulasi, cetak/PDF, dan pembatasan hak akses read-only.
 */
class KepalaSekolahLaporanTest extends TestCase
{
    use RefreshDatabase;

    private int $urutan = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Migrasi awal sudah membuat tahun aktif dari konfigurasi. Pastikan
        // data uji memakai tahun yang sama agar tidak melanggar unique index.
        TahunAjaran::query()->update(['is_active' => false]);
        TahunAjaran::updateOrCreate(['tahun' => 2025], ['nama' => '2025/2026', 'is_active' => false]);
        TahunAjaran::updateOrCreate(['tahun' => 2026], ['nama' => '2026/2027', 'is_active' => true]);
    }

    private function kepalaSekolah(): User
    {
        return User::factory()->create([
            'role' => 'kepala_sekolah',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function buatPendaftaran(array $atribut = [], ?string $statusSeleksi = null): Pendaftaran
    {
        $this->urutan++;

        $user = User::factory()->create([
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $calonMurid = CalonMurid::create([
            'user_id' => $user->id,
            'nama_lengkap' => $atribut['nama'] ?? 'Calon Santri '.$this->urutan,
        ]);

        unset($atribut['nama']);

        $pendaftaran = Pendaftaran::create(array_merge([
            'calon_murid_id' => $calonMurid->id,
            'nomor_pendaftaran' => 'PSB-TEST-'.str_pad((string) $this->urutan, 3, '0', STR_PAD_LEFT),
            'tahun_penerimaan' => 2026,
            'tanggal_pendaftaran' => '2026-01-10 08:00:00',
            'jalur_pendidikan' => 'MTs MIC',
            'status_pendaftaran' => 'Menunggu Verifikasi',
            'status_kelengkapan' => 'Menunggu Verifikasi',
        ], $atribut));

        if ($statusSeleksi !== null) {
            Seleksi::create([
                'pendaftaran_id' => $pendaftaran->id,
                'status_kelulusan' => $statusSeleksi,
            ]);
        }

        return $pendaftaran;
    }

    public function test_laporan_default_memakai_tahun_ajaran_aktif(): void
    {
        $this->buatPendaftaran(['jalur_pendidikan' => 'MTs MIC']);
        $this->buatPendaftaran(['jalur_pendidikan' => 'MA MIC']);
        $this->buatPendaftaran(['tahun_penerimaan' => 2025, 'jalur_pendidikan' => 'Tahfidz MIC']);

        $response = $this->actingAs($this->kepalaSekolah())->get(route('kepala-sekolah.laporan'));

        $response->assertOk();
        $response->assertSee('Tahun Ajaran 2026/2027');
        $this->assertSame('2026', $response->viewData('tahunTerpilih'));
        $this->assertSame(2, $response->viewData('totalPendaftar'));
        $this->assertSame(1, $response->viewData('rekapMts'));
        $this->assertSame(1, $response->viewData('rekapMa'));
        $this->assertSame(0, $response->viewData('rekapMadin'));
    }

    public function test_memilih_tahun_ajaran_lain_mengubah_seluruh_angka(): void
    {
        $this->buatPendaftaran(['jalur_pendidikan' => 'MTs MIC']);
        $this->buatPendaftaran(['tahun_penerimaan' => 2025, 'jalur_pendidikan' => 'Tahfidz MIC']);
        $this->buatPendaftaran(['tahun_penerimaan' => 2025, 'jalur_pendidikan' => 'Tahfidz MIC']);

        $response = $this->actingAs($this->kepalaSekolah())
            ->get(route('kepala-sekolah.laporan', ['tahun_ajaran' => '2025']));

        $response->assertOk();
        $response->assertSee('Tahun Ajaran 2025/2026');
        $this->assertSame(2, $response->viewData('totalPendaftar'));
        $this->assertSame(2, $response->viewData('rekapMadin'));
        $this->assertSame(0, $response->viewData('rekapMts'));
    }

    public function test_filter_rentang_tanggal_membatasi_data_sesuai_periode(): void
    {
        $this->buatPendaftaran(['tanggal_pendaftaran' => '2026-01-05 08:00:00']);
        $this->buatPendaftaran(['tanggal_pendaftaran' => '2026-02-10 08:00:00']);
        $this->buatPendaftaran(['tanggal_pendaftaran' => '2026-03-20 08:00:00']);

        $response = $this->actingAs($this->kepalaSekolah())->get(route('kepala-sekolah.laporan', [
            'tahun_ajaran' => '2026',
            'tanggal_mulai' => '2026-02-01',
            'tanggal_akhir' => '2026-02-28',
        ]));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('totalPendaftar'));
        $this->assertSame(1, $response->viewData('rekapMts'));

        // Tanggal terbalik tetap ditukar otomatis, bukan menghasilkan nol.
        $terbalik = $this->actingAs($this->kepalaSekolah())->get(route('kepala-sekolah.laporan', [
            'tahun_ajaran' => '2026',
            'tanggal_mulai' => '2026-02-28',
            'tanggal_akhir' => '2026-02-01',
        ]));

        $this->assertSame(1, $terbalik->viewData('totalPendaftar'));

        // Tahun "Semua" dengan satu batas tanggal tetap dihitung benar.
        $terbuka = $this->actingAs($this->kepalaSekolah())->get(route('kepala-sekolah.laporan', [
            'tahun_ajaran' => 'Semua',
            'tanggal_mulai' => '2026-02-01',
        ]));

        $terbuka->assertOk();
        $this->assertSame(2, $terbuka->viewData('totalPendaftar'));
    }

    public function test_rekapitulasi_jalur_dan_status_dihitung_dari_data_asli(): void
    {
        $this->buatPendaftaran(['jalur_pendidikan' => 'MTs MIC'], 'Diterima');
        $this->buatPendaftaran(['jalur_pendidikan' => 'MTs MIC'], 'Dalam Proses Seleksi');
        $this->buatPendaftaran(['jalur_pendidikan' => 'MA MIC'], 'Ditolak');
        $this->buatPendaftaran([
            'jalur_pendidikan' => 'Tahfidz MIC',
            'status_pendaftaran' => 'Dokumen Lengkap',
            'status_kelengkapan' => 'Dokumen Lengkap',
        ]);
        $this->buatPendaftaran([
            'jalur_pendidikan' => null,
            'tanggal_pendaftaran' => null,
            'status_pendaftaran' => 'Draft',
            'status_kelengkapan' => 'Belum Lengkap',
        ]);

        $response = $this->actingAs($this->kepalaSekolah())->get(route('kepala-sekolah.laporan'));

        $rekapJalur = $response->viewData('rekapPerJalur');

        $this->assertSame(2, $rekapJalur['MTs MIC']['total']);
        $this->assertSame(1, $rekapJalur['MTs MIC']['diterima']);
        $this->assertSame(1, $rekapJalur['MA MIC']['total']);
        $this->assertSame(1, $rekapJalur['MA MIC']['ditolak']);
        $this->assertSame(1, $rekapJalur['Tahfidz MIC']['total']);
        $this->assertSame(1, $rekapJalur['Belum Memilih Jalur']['total']);

        $this->assertSame(5, $response->viewData('totalPendaftar'));
        $this->assertSame(1, $response->viewData('diterima'));
        $this->assertSame(1, $response->viewData('tidakDiterima'));
        $this->assertSame(1, $response->viewData('mengikutiSeleksi'));
        $this->assertSame(1, $response->viewData('dokumenLengkap'));
        $this->assertSame(4, $response->viewData('dokumenBelumLengkap'));

        $status = $response->viewData('rekapStatus');
        $this->assertSame(3, $status['Menunggu Verifikasi']);
        $this->assertSame(1, $status['Dokumen Lengkap']);
        $this->assertSame(1, $status['Draft']);

        $grafik = collect($response->viewData('grafikPeriode'))->sum('total');
        $this->assertSame(4, $grafik);
    }

    public function test_periode_tanpa_data_menampilkan_informasi_kosong_di_layar_dan_cetak(): void
    {
        $this->buatPendaftaran();

        $parameter = [
            'tahun_ajaran' => '2026',
            'tanggal_mulai' => '2030-01-01',
            'tanggal_akhir' => '2030-12-31',
        ];

        $layar = $this->actingAs($this->kepalaSekolah())
            ->get(route('kepala-sekolah.laporan', $parameter));

        $layar->assertOk();
        $layar->assertSee('Belum ada data.');
        $this->assertSame(0, $layar->viewData('totalPendaftar'));

        $cetak = $this->actingAs($this->kepalaSekolah())
            ->get(route('kepala-sekolah.laporan.cetak', $parameter));

        $cetak->assertOk();
        $cetak->assertSee('Belum ada data.');
    }

    public function test_halaman_cetak_mengikuti_filter_periode(): void
    {
        $this->buatPendaftaran(['nama' => 'Santri Tahun Ini']);
        $this->buatPendaftaran(['tahun_penerimaan' => 2025, 'nama' => 'Santri Tahun Lama']);

        $response = $this->actingAs($this->kepalaSekolah())
            ->get(route('kepala-sekolah.laporan.cetak', ['tahun_ajaran' => '2025']));

        $response->assertOk();
        $response->assertSee('Tahun Ajaran 2025/2026');
        $response->assertSee('Santri Tahun Lama');
        $response->assertDontSee('Santri Tahun Ini');
    }

    public function test_pdf_mengikuti_filter_periode_dan_nama_berkas(): void
    {
        $this->buatPendaftaran(['tahun_penerimaan' => 2025]);

        $response = $this->actingAs($this->kepalaSekolah())
            ->get(route('kepala-sekolah.laporan.pdf', ['tahun_ajaran' => '2025']));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('tahun-2025', (string) $response->headers->get('content-disposition'));

        $kosong = $this->actingAs($this->kepalaSekolah())
            ->get(route('kepala-sekolah.laporan.pdf', [
                'tahun_ajaran' => '2025',
                'tanggal_mulai' => '2030-01-01',
                'tanggal_akhir' => '2030-12-31',
            ]));

        $kosong->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $kosong->headers->get('content-type'));
    }

    public function test_laporan_kepala_sekolah_hanya_punya_rute_baca(): void
    {
        $rute = collect(Route::getRoutes())
            ->filter(fn ($rute) => str_starts_with((string) $rute->getName(), 'kepala-sekolah.'));

        $this->assertNotEmpty($rute);

        $metode = $rute->flatMap(fn ($rute) => $rute->methods())->unique()->values()->all();

        $this->assertSame([], array_values(array_diff($metode, ['GET', 'HEAD'])));
    }

    public function test_role_lain_tidak_boleh_membuka_laporan_kepala_sekolah(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $calonMurid = User::factory()->create(['role' => 'calon_murid', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('kepala-sekolah.laporan'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($calonMurid)
            ->get(route('kepala-sekolah.laporan'))
            ->assertRedirect(route('calon-murid.dashboard'));

        $this->actingAs($calonMurid)
            ->get(route('kepala-sekolah.laporan.pdf'))
            ->assertRedirect(route('calon-murid.dashboard'));
    }
}
