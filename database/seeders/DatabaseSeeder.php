<?php

namespace Database\Seeders;

use App\Models\CalonMurid;
use App\Models\DokumenPersyaratan;
use App\Models\Notification;
use App\Models\OrangTuaWali;
use App\Models\Pendaftaran;
use App\Models\Seleksi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Dokumen disimpan pada disk privat (storage/app/private/dokumen).
        Storage::disk('local')->makeDirectory('dokumen');
        $sampleDocContent = "%PDF-1.4\n% Sample PDF for PSB MIC Document Verification\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/MediaBox[0 0 595 842]/Parent 2 0 R/Resources<<>>>>endobj xref 0 4 0000000000 65535 f 0000000010 00000 n 0000000079 00000 n 0000000136 00000 n trailer<</Size 4/Root 1 0 R>>startxref 225%%EOF";
        Storage::disk('local')->put('dokumen/sample_berkas.pdf', $sampleDocContent);

        // 1. User Super Admin (hak akses khusus & keamanan ketat)
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@mic.sch.id'],
            [
                'name' => 'Super Admin PSB MIC',
                'phone' => '081200000001',
                'role' => 'admin',
                'is_super_admin' => true,
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make(env('SUPER_ADMIN_PASSWORD', 'Super#PMB2026!')),
            ]
        );

        Notification::send(
            $superAdmin->id,
            'Selamat Datang Super Admin',
            'Akun Super Admin PSB MIC aktif. Gunakan menu Manajemen Akun Admin untuk mengatur hak akses administrator.',
            '/admin/dashboard'
        );

        // 2. User Admin PSB
        $admin = User::create([
            'name' => 'Admin PMB MIC',
            'email' => 'admin@mic.sch.id',
            'phone' => '081234567890',
            'role' => 'admin',
            'is_super_admin' => false,
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make(env('ADMIN_PASSWORD', 'Admin#PMB2026!')),
        ]);

        Notification::send(
            $admin->id,
            'Selamat Datang di Sistem PSB MIC',
            'Sistem PSB MIC telah siap digunakan untuk periode penerimaan santri baru.',
            '/admin/dashboard'
        );

        // 3. User Kepala Sekolah
        $kepsek = User::create([
            'name' => 'K.H. Ahmad Dahlan, M.Pd.I',
            'email' => 'kepsek@mic.sch.id',
            'phone' => '081234567891',
            'role' => 'kepala_sekolah',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make(env('KEPSEK_PASSWORD', 'Kepsek#PMB2026!')),
        ]);

        Notification::send(
            $kepsek->id,
            'Akses Dashboard Kepala Sekolah',
            'Anda memiliki akses pemantauan dan rekapitulasi laporan PSB MIC.',
            '/kepala-sekolah/dashboard'
        );

        // 3. Calon Murid 1: Ahmad Fauzan (MTs MIC - Diterima)
        $user1 = User::create([
            'name' => 'Ahmad Fauzan',
            'email' => 'fauzan@gmail.com',
            'phone' => '082198765432',
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $cm1 = CalonMurid::create([
            'user_id' => $user1->id,
            'nama_lengkap' => 'Ahmad Fauzan',
            'nisn' => '0091234567',
            'nik' => '3201123456780001',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2013-05-14', // 13 tahun (Tahun Penerimaan 2026 - Tahun Lahir 2013)
            'jenis_kelamin' => 'Laki-laki',
            'agama' => 'Islam',
            'alamat' => 'Jl. Pesantren No. 12, Sukajadi, Bandung',
            'asal_sekolah' => 'SDIT Insan Mandiri Bandung',
            'jenjang_pendidikan_sebelumnya' => 'SD/MI',
        ]);

        OrangTuaWali::create([
            'calon_murid_id' => $cm1->id,
            'nama_ayah' => 'H. Rahmat Hidayat',
            'pekerjaan_ayah' => 'Wiraswasta',
            'tempat_lahir_ayah' => 'Bandung',
            'tanggal_lahir_ayah' => '1980-04-12',
            'no_hp_ayah' => '08122334455',
            'nama_ibu' => 'Hj. Siti Aminah',
            'pekerjaan_ibu' => 'Guru',
            'tempat_lahir_ibu' => 'Cimahi',
            'tanggal_lahir_ibu' => '1984-08-20',
            'no_hp_ibu' => '08133445566',
        ]);

        $p1 = Pendaftaran::create([
            'calon_murid_id' => $cm1->id,
            'nomor_pendaftaran' => 'PSB-2026-001',
            'tanggal_pendaftaran' => now()->subDays(5),
            'jalur_pendidikan' => 'MTs MIC',
            'status_pendaftaran' => 'Selesai',
            'status_kelengkapan' => 'Dokumen Lengkap',
            'catatan' => 'Berkas pendaftaran telah diverifikasi dan dinyatakan lulus seleksi.',
        ]);

        foreach (Pendaftaran::DOKUMEN_WAJIB as $docName) {
            DokumenPersyaratan::create([
                'pendaftaran_id' => $p1->id,
                'jenis_dokumen' => $docName,
                'nama_file' => strtolower(str_replace([' ', '/', '(', ')'], '_', $docName)).'_fauzan.pdf',
                'path_file' => 'dokumen/sample_berkas.pdf',
                'tanggal_upload' => now()->subDays(5),
                'status_dokumen' => 'Disetujui',
                'alasan_penolakan' => null,
            ]);
        }

        Seleksi::create([
            'pendaftaran_id' => $p1->id,
            'jadwal_seleksi' => now()->subDays(2),
            'lokasi_ruang' => 'Ruang Ujian Gedung A - Lab Bahasa',
            'nilai' => 88.50,
            'catatan_seleksi' => 'Kemampuan membaca Al-Quran sangat baik, tes potensi akademik memuaskan.',
            'status_kelulusan' => 'Diterima',
        ]);

        Notification::send(
            $user1->id,
            'Selamat! Anda Dinyatakan DITERIMA',
            'Alhamdulillah, Anda telah dinyatakan diterima di MTs MIC. Silakan unduh bukti kelulusan pada dashboard.',
            '/calon-murid/status-seleksi'
        );

        // 4. Calon Murid 2: Siti Aisyah (MA MIC - Menunggu Verifikasi)
        $user2 = User::create([
            'name' => 'Siti Aisyah',
            'email' => 'aisyah@gmail.com',
            'phone' => '082212345678',
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $cm2 = CalonMurid::create([
            'user_id' => $user2->id,
            'nama_lengkap' => 'Siti Aisyah',
            'nisn' => '0082345678',
            'nik' => '3201123456780002',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2010-09-19', // 16 tahun (Tahun Penerimaan 2026 - Tahun Lahir 2010)
            'jenis_kelamin' => 'Perempuan',
            'agama' => 'Islam',
            'alamat' => 'Jl. Cempaka Putih Timur No. 45, Jakarta Pusat',
            'asal_sekolah' => 'SMP Islam Al-Azhar',
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        OrangTuaWali::create([
            'calon_murid_id' => $cm2->id,
            'nama_ayah' => 'Drs. Bambang Sudiro',
            'pekerjaan_ayah' => 'PNS',
            'tempat_lahir_ayah' => 'Solo',
            'tanggal_lahir_ayah' => '1976-02-10',
            'no_hp_ayah' => '081277665544',
            'nama_ibu' => 'Dr. Ratna Kartika',
            'pekerjaan_ibu' => 'Dokter',
            'tempat_lahir_ibu' => 'Jakarta',
            'tanggal_lahir_ibu' => '1979-11-15',
            'no_hp_ibu' => '081299887766',
        ]);

        $p2 = Pendaftaran::create([
            'calon_murid_id' => $cm2->id,
            'nomor_pendaftaran' => 'PSB-2026-002',
            'tanggal_pendaftaran' => now()->subDays(2),
            'jalur_pendidikan' => 'MA MIC',
            'status_pendaftaran' => 'Menunggu Verifikasi',
            'status_kelengkapan' => 'Menunggu Verifikasi',
            'catatan' => 'Berkas pendaftaran sedang dalam antrean verifikasi Admin PSB.',
        ]);

        foreach (Pendaftaran::DOKUMEN_WAJIB as $docName) {
            DokumenPersyaratan::create([
                'pendaftaran_id' => $p2->id,
                'jenis_dokumen' => $docName,
                'nama_file' => strtolower(str_replace([' ', '/', '(', ')'], '_', $docName)).'_aisyah.pdf',
                'path_file' => 'dokumen/sample_berkas.pdf',
                'tanggal_upload' => now()->subDays(2),
                'status_dokumen' => 'Menunggu Verifikasi',
                'alasan_penolakan' => null,
            ]);
        }

        Seleksi::create([
            'pendaftaran_id' => $p2->id,
            'jadwal_seleksi' => now()->addDays(3),
            'lokasi_ruang' => 'Ruang Ujian Gedung B - Lantai 2',
            'nilai' => null,
            'catatan_seleksi' => 'Menunggu verifikasi berkas selesai.',
            'status_kelulusan' => 'Belum Seleksi',
        ]);

        Notification::send(
            $user2->id,
            'Pendaftaran Berhasil Dikirim',
            'Pendaftaran berhasil dikirim. Silakan menunggu proses verifikasi oleh Admin PSB.',
            '/calon-murid/dashboard'
        );

        // 5. Calon Murid 3: Muhammad Rizky (Tahfidz MIC - Dalam Proses Seleksi)
        $user3 = User::create([
            'name' => 'Muhammad Rizky',
            'email' => 'rizky@gmail.com',
            'phone' => '082312345678',
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $cm3 = CalonMurid::create([
            'user_id' => $user3->id,
            'nama_lengkap' => 'Muhammad Rizky',
            'nisn' => '0093456789',
            'nik' => '3201123456780003',
            'tempat_lahir' => 'Bogor',
            'tanggal_lahir' => '2012-01-25', // 14 tahun (Tahun Penerimaan 2026 - Tahun Lahir 2012)
            'jenis_kelamin' => 'Laki-laki',
            'agama' => 'Islam',
            'alamat' => 'Jl. Pajajaran No. 78, Bogor',
            'asal_sekolah' => 'SD Negeri 1 Bogor',
            'jenjang_pendidikan_sebelumnya' => 'SD/MI',
        ]);

        OrangTuaWali::create([
            'calon_murid_id' => $cm3->id,
            'nama_ayah' => 'Hendro Santoso',
            'pekerjaan_ayah' => 'Karyawan Swasta',
            'tempat_lahir_ayah' => 'Bogor',
            'tanggal_lahir_ayah' => '1981-06-03',
            'no_hp_ayah' => '081311223344',
            'nama_ibu' => 'Dewi Lestari',
            'pekerjaan_ibu' => 'Ibu Rumah Tangga',
            'tempat_lahir_ibu' => 'Sukabumi',
            'tanggal_lahir_ibu' => '1983-09-12',
            'no_hp_ibu' => '081355667788',
        ]);

        $p3 = Pendaftaran::create([
            'calon_murid_id' => $cm3->id,
            'nomor_pendaftaran' => 'PSB-2026-003',
            'tanggal_pendaftaran' => now()->subDays(4),
            'jalur_pendidikan' => 'Tahfidz MIC',
            'status_pendaftaran' => 'Dalam Proses Seleksi',
            'status_kelengkapan' => 'Dokumen Lengkap',
            'catatan' => 'Dokumen telah diverifikasi dan disetujui. Silakan ikuti tahapan tes seleksi.',
        ]);

        foreach (Pendaftaran::DOKUMEN_WAJIB as $docName) {
            DokumenPersyaratan::create([
                'pendaftaran_id' => $p3->id,
                'jenis_dokumen' => $docName,
                'nama_file' => strtolower(str_replace([' ', '/', '(', ')'], '_', $docName)).'_rizky.pdf',
                'path_file' => 'dokumen/sample_berkas.pdf',
                'tanggal_upload' => now()->subDays(4),
                'status_dokumen' => 'Disetujui',
                'alasan_penolakan' => null,
            ]);
        }

        Seleksi::create([
            'pendaftaran_id' => $p3->id,
            'jadwal_seleksi' => now()->addDays(1),
            'lokasi_ruang' => 'Ruang Seleksi Utama - Gedung Asrama Putra',
            'nilai' => 75.00,
            'catatan_seleksi' => 'Tahap tes wawancara santri sedang berlangsung.',
            'status_kelulusan' => 'Dalam Proses Seleksi',
        ]);

        Notification::send(
            $user3->id,
            'Tahap Seleksi Diumumkan',
            'Dokumen Anda telah lengkap dan disetujui. Jadwal seleksi telah ditentukan.',
            '/calon-murid/status-seleksi'
        );

        // 6. Calon Murid 4: Nurul Hidayah (Calon Murid Baru - Status Draft)
        $user4 = User::create([
            'name' => 'Nurul Hidayah',
            'email' => 'nurul@gmail.com',
            'phone' => '082412345678',
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $cm4 = CalonMurid::create([
            'user_id' => $user4->id,
            'nama_lengkap' => 'Nurul Hidayah',
            'nisn' => '0094567890',
            'nik' => '3201123456780004',
            'tempat_lahir' => 'Tasikmalaya',
            'tanggal_lahir' => '2013-12-05', // 13 tahun (Tahun Penerimaan 2026 - Tahun Lahir 2013)
            'jenis_kelamin' => 'Perempuan',
            'agama' => 'Islam',
            'alamat' => 'Jl. Singaparna No. 23, Tasikmalaya',
            'asal_sekolah' => 'MI Al-Falah',
            'jenjang_pendidikan_sebelumnya' => 'SD/MI',
        ]);

        OrangTuaWali::create([
            'calon_murid_id' => $cm4->id,
            'nama_ayah' => 'Ahmad Zaenuri',
            'pekerjaan_ayah' => 'Petani / Pekebun',
            'tempat_lahir_ayah' => 'Tasikmalaya',
            'tanggal_lahir_ayah' => '1978-03-18',
            'no_hp_ayah' => '081299001122',
            'nama_ibu' => 'Halimah',
            'pekerjaan_ibu' => 'Ibu Rumah Tangga',
            'tempat_lahir_ibu' => 'Tasikmalaya',
            'tanggal_lahir_ibu' => '1982-07-22',
            'no_hp_ibu' => '081233448899',
        ]);

        // Nurul baru membuat draft pendaftaran (belum submit)
        Pendaftaran::create([
            'calon_murid_id' => $cm4->id,
            'nomor_pendaftaran' => null,
            'tanggal_pendaftaran' => null,
            'jalur_pendidikan' => 'MTs MIC',
            'status_pendaftaran' => 'Draft',
            'status_kelengkapan' => 'Belum Lengkap',
            'catatan' => 'Silakan upload seluruh dokumen persyaratan sebelum melakukan submit.',
        ]);

        Notification::send(
            $user4->id,
            'Selamat Datang di PSB MIC',
            'Silakan lengkapi data diri, data orang tua/wali, pilih Jalur Pendidikan, dan unggah dokumen persyaratan untuk menyelesaikan pendaftaran.',
            '/calon-murid/dashboard'
        );

        // 7. Calon Murid 5: Farhan Maulana (Dokumen Ditolak Perlu Upload Ulang)
        $user5 = User::create([
            'name' => 'Farhan Maulana',
            'email' => 'farhan@gmail.com',
            'phone' => '082512345678',
            'role' => 'calon_murid',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $cm5 = CalonMurid::create([
            'user_id' => $user5->id,
            'nama_lengkap' => 'Farhan Maulana',
            'nisn' => '0095678901',
            'nik' => '3201123456780005',
            'tempat_lahir' => 'Cirebon',
            'tanggal_lahir' => '2010-07-11', // 16 tahun (Tahun Penerimaan 2026 - Tahun Lahir 2010)
            'jenis_kelamin' => 'Laki-laki',
            'agama' => 'Islam',
            'alamat' => 'Jl. Kartini No. 89, Cirebon',
            'asal_sekolah' => 'MTs Negeri 1 Cirebon',
            'jenjang_pendidikan_sebelumnya' => 'SMP/MTs',
        ]);

        OrangTuaWali::create([
            'calon_murid_id' => $cm5->id,
            'nama_ayah' => 'Dedi Supriadi',
            'pekerjaan_ayah' => 'Pedagang',
            'tempat_lahir_ayah' => 'Cirebon',
            'tanggal_lahir_ayah' => '1977-01-20',
            'no_hp_ayah' => '081399881122',
            'nama_ibu' => 'Nuraini',
            'pekerjaan_ibu' => 'Ibu Rumah Tangga',
            'tempat_lahir_ibu' => 'Kuningan',
            'tanggal_lahir_ibu' => '1980-05-10',
            'no_hp_ibu' => '081399882233',
        ]);

        $p5 = Pendaftaran::create([
            'calon_murid_id' => $cm5->id,
            'nomor_pendaftaran' => 'PSB-2026-004',
            'tanggal_pendaftaran' => now()->subDays(3),
            'jalur_pendidikan' => 'MA MIC',
            'status_pendaftaran' => 'Dokumen Belum Lengkap',
            'status_kelengkapan' => 'Perlu Perbaikan',
            'catatan' => 'Pas Foto ditolak karena foto buram dan tidak berlatar belakang merah/biru. Silakan upload ulang.',
        ]);

        DokumenPersyaratan::create([
            'pendaftaran_id' => $p5->id,
            'jenis_dokumen' => 'Pas Foto',
            'nama_file' => 'pas_foto_farhan.jpg',
            'path_file' => 'dokumen/sample_berkas.pdf',
            'tanggal_upload' => now()->subDays(3),
            'status_dokumen' => 'Ditolak',
            'is_reupload_allowed' => true,
            'alasan_penolakan' => 'Dokumen ditolak karena foto tidak jelas. Silakan upload ulang dengan resolusi tajam.',
            'catatan_admin' => 'Pas foto buram. Silakan unggah ulang dengan latar belakang merah/biru dan resolusi tajam.',
        ]);

        DokumenPersyaratan::create([
            'pendaftaran_id' => $p5->id,
            'jenis_dokumen' => 'Akta Kelahiran',
            'nama_file' => 'akta_kelahiran_farhan.pdf',
            'path_file' => 'dokumen/sample_berkas.pdf',
            'tanggal_upload' => now()->subDays(3),
            'status_dokumen' => 'Disetujui',
            'alasan_penolakan' => null,
        ]);

        DokumenPersyaratan::create([
            'pendaftaran_id' => $p5->id,
            'jenis_dokumen' => 'Kartu Keluarga (KK)',
            'nama_file' => 'kk_farhan.pdf',
            'path_file' => 'dokumen/sample_berkas.pdf',
            'tanggal_upload' => now()->subDays(3),
            'status_dokumen' => 'Disetujui',
            'alasan_penolakan' => null,
        ]);

        DokumenPersyaratan::create([
            'pendaftaran_id' => $p5->id,
            'jenis_dokumen' => 'Ijazah/SKL',
            'nama_file' => 'ijazah_farhan.pdf',
            'path_file' => 'dokumen/sample_berkas.pdf',
            'tanggal_upload' => now()->subDays(3),
            'status_dokumen' => 'Disetujui',
            'alasan_penolakan' => null,
        ]);

        DokumenPersyaratan::create([
            'pendaftaran_id' => $p5->id,
            'jenis_dokumen' => 'Transkrip Nilai',
            'nama_file' => 'transkrip_farhan.pdf',
            'path_file' => 'dokumen/sample_berkas.pdf',
            'tanggal_upload' => now()->subDays(3),
            'status_dokumen' => 'Disetujui',
            'alasan_penolakan' => null,
        ]);

        Notification::send(
            $user5->id,
            'Dokumen Pas Foto Perlu Diperbaiki',
            'Dokumen ditolak karena foto tidak jelas. Silakan upload ulang pas foto Anda.',
            '/calon-murid/dokumen'
        );
    }
}
