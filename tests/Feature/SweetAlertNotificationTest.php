<?php

namespace Tests\Feature;

use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Memastikan notifikasi lama sudah diganti SweetAlert2 pada seluruh layout,
 * pesan backend tampil sesuai jenisnya, dan tindakan berisiko memakai
 * konfirmasi SweetAlert2.
 */
class SweetAlertNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@mic.sch.id')->firstOrFail();
    }

    private function superAdmin(): User
    {
        return User::where('email', 'superadmin@mic.sch.id')->firstOrFail();
    }

    private function kepalaSekolah(): User
    {
        return User::where('email', 'kepsek@mic.sch.id')->firstOrFail();
    }

    private function calonMurid(): User
    {
        return User::where('email', 'fauzan@gmail.com')->firstOrFail();
    }

    public function test_notifikasi_berhasil_ditampilkan_sebagai_sweetalert(): void
    {
        $response = $this->actingAs($this->admin())
            ->withSession(['success' => 'Data pendaftaran berhasil diperbarui.'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('vendor/sweetalert2/sweetalert2.all.min.js');
        $response->assertSee('"icon":"success"', false);
        $response->assertSee('"title":"Berhasil"', false);
        $response->assertSee('Data pendaftaran berhasil diperbarui.', false);
    }

    public function test_notifikasi_gagal_tidak_menampilkan_pesan_berhasil(): void
    {
        $response = $this->actingAs($this->admin())
            ->withSession(['error' => 'Gagal menyimpan data pendaftaran.'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('"icon":"error"', false);
        $response->assertSee('"title":"Gagal diproses"', false);
        $response->assertSee('Gagal menyimpan data pendaftaran.', false);
        $response->assertDontSee('"icon":"success"', false);
    }

    public function test_peringatan_ditampilkan_sebagai_sweetalert_warning(): void
    {
        $response = $this->actingAs($this->admin())
            ->withSession(['warning' => 'Dokumen belum lengkap.'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('"icon":"warning"', false);
        $response->assertSee('"title":"Perhatian"', false);
        $response->assertSee('Dokumen belum lengkap.', false);
    }

    public function test_error_validasi_form_tampil_sebagai_sweetalert(): void
    {
        $response = $this->actingAs($this->admin())
            ->from(route('admin.profil'))
            ->followingRedirects()
            ->post(route('admin.profil.update'), [
                'name' => '',
                'phone' => '',
            ]);

        $response->assertOk();
        $response->assertSee('"icon":"error"', false);
        $response->assertSee('"title":"Data belum lengkap"', false);
        $response->assertSee('"daftar"', false);
    }

    public function test_tidak_ada_alert_bootstrap_lama_yang_tersisa(): void
    {
        $response = $this->actingAs($this->admin())
            ->withSession(['success' => 'Pesan uji.'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertDontSee('alert-dismissible fade show card-modern', false);
    }

    public function test_sweetalert_tampil_pada_setiap_role(): void
    {
        $halaman = [
            'calon_murid' => [$this->calonMurid(), route('calon-murid.dashboard')],
            'admin' => [$this->admin(), route('admin.dashboard')],
            'kepala_sekolah' => [$this->kepalaSekolah(), route('kepala-sekolah.dashboard')],
        ];

        foreach ($halaman as $role => [$user, $url]) {
            $response = $this->actingAs($user)
                ->withSession(['success' => "Pesan untuk {$role} berhasil."])
                ->get($url);

            $response->assertOk();
            $response->assertSee('sweetalert2.all.min.js');
            $response->assertSee("Pesan untuk {$role} berhasil.", false);
        }
    }

    public function test_logout_memakai_konfirmasi_sweetalert(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('data-confirm="Apakah Anda yakin ingin keluar dari sistem?"', false);
        $response->assertDontSee('onsubmit="return confirm', false);
    }

    public function test_perubahan_status_akun_memakai_konfirmasi_sweetalert(): void
    {
        $response = $this->actingAs($this->superAdmin())
            ->get(route('admin.super-admin.akun-admin.index'));

        $response->assertOk();
        $response->assertSee('data-confirm="Ubah status aktif akun', false);
        $response->assertDontSee('onsubmit="return confirm', false);
    }

    public function test_aktivasi_tahun_ajaran_memakai_konfirmasi_sweetalert(): void
    {
        TahunAjaran::create(['tahun' => 2027, 'nama' => '2027/2028', 'is_active' => false]);

        $response = $this->actingAs($this->superAdmin())
            ->get(route('admin.super-admin.tahun-ajaran.index'));

        $response->assertOk();
        $response->assertSee('data-confirm="Aktifkan tahun ajaran', false);
        $response->assertDontSee('onsubmit="return confirm', false);
    }

    public function test_notifikasi_berhasil_unggah_dokumen_tampil_sebagai_sweetalert(): void
    {
        $response = $this->actingAs($this->calonMurid())
            ->withSession(['success' => 'Dokumen Pas Foto berhasil diunggah dan langsung dikunci.'])
            ->get(route('calon-murid.dokumen'));

        $response->assertOk();
        $response->assertSee('"icon":"success"', false);
        $response->assertSee('Dokumen Pas Foto berhasil diunggah dan langsung dikunci.', false);
    }

    public function test_sweetalert_hanya_dimuat_sekali_dan_tidak_ada_notifikasi_ganda(): void
    {
        $response = $this->actingAs($this->admin())
            ->withSession(['success' => 'Hanya satu pesan.'])
            ->get(route('admin.dashboard'));

        $response->assertOk();

        $isi = $response->getContent();

        $this->assertSame(1, substr_count($isi, 'sweetalert2.all.min.js'));
        $this->assertSame(1, substr_count($isi, '"title":"Berhasil"'));
    }

    public function test_submit_pendaftaran_tidak_lagi_memakai_konfirmasi_native(): void
    {
        $sumber = file_get_contents(resource_path('views/calon-murid/pendaftaran.blade.php'));

        $this->assertStringContainsString('data-confirm="Apakah Anda yakin data yang diisi sudah benar?', $sumber);
        $this->assertStringNotContainsString('onsubmit="return confirm', $sumber);
    }

    public function test_verifikasi_dokumen_memakai_konfirmasi_sweetalert(): void
    {
        foreach ([
            'resources/views/admin/verifikasi/show.blade.php',
            'resources/views/admin/pendaftaran/show.blade.php',
            'resources/views/admin/seleksi/index.blade.php',
            'resources/views/admin/super/tahun-ajaran.blade.php',
            'resources/views/admin/super/akun-admin.blade.php',
            'resources/views/calon-murid/dokumen.blade.php',
        ] as $berkas) {
            $sumber = file_get_contents(base_path($berkas));

            $this->assertStringContainsString('data-confirm=', $sumber, "{$berkas} belum memakai konfirmasi SweetAlert2.");
            $this->assertStringNotContainsString('onsubmit="return confirm', $sumber, "{$berkas} masih memakai confirm() native.");
        }
    }
}
