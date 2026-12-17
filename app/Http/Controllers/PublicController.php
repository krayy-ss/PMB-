<?php

namespace App\Http\Controllers;

class PublicController extends Controller
{
    public function index()
    {
        $jalurList = [
            [
                'id' => 'mts',
                'nama' => 'MTs MIC',
                'jenjang' => 'Madrasah Tsanawiyah (Setingkat SMP)',
                'badge' => 'Terakreditasi A',
                'deskripsi' => 'Pendidikan formal tingkat menengah pertama yang memadukan kurikulum Kementerian Agama/Kemendikbud dengan kurikulum kepesantrenan, tahfidz Al-Qur\'an, dan pembiasaan akhlak karimah.',
                'keunggulan' => [
                    'Target Tahfidz minimal 5 Juz',
                    'Bahasa Arab & Inggris aktif harian',
                    'Laboratorium Komputer & Sains modern',
                    'Bimbingan Olimpiade & Riset Ilmiah Remaja',
                    'Asrama santri representatif dan kondusif',
                ],
                'icon' => 'fa-graduation-cap',
                'color' => '#0f5132',
            ],
            [
                'id' => 'ma',
                'nama' => 'MA MIC',
                'jenjang' => 'Madrasah Aliyah (Setingkat SMA)',
                'badge' => 'Terakreditasi A Unggul',
                'deskripsi' => 'Jenjang pendidikan menengah atas yang fokus pada penguatan sains modern, wawasan keislaman komprehensif, persiapan masuk PTN favorit dalam negeri dan Universitas di Timur Tengah (Al-Azhar dsb).',
                'keunggulan' => [
                    'Program Intensif Masuk PTN & Luar Negeri',
                    'Kajian Kitab Kuning & Dirasah Islamiyah',
                    'Program Tahfidz bersanad hingga 30 Juz',
                    'Leadership & Entrepreneurship Santri',
                    'Penguasaan Teknologi Digital & Coding Dasar',
                ],
                'icon' => 'fa-award',
                'color' => '#146c43',
            ],
            [
                'id' => 'madin',
                'nama' => 'Tahfidz MIC',
                'jenjang' => 'Program Tahfidz & Kajian Kitab',
                'badge' => 'Khas Pesantren Salaf-Modern',
                'deskripsi' => 'Pendidikan keagamaan non-formal intensif yang berfokus mendalam pada kajian tafsir, hadits, fiqih, gramatika bahasa Arab (Nahwu-Shorof), serta hafalan Al-Qur\'an dengan metode mutqin.',
                'keunggulan' => [
                    'Sanad Tahfidz Al-Qur\'an muttashil ke Rasulullah SAW',
                    'Khatam Kitab-Kitab Mu\'tabarah',
                    'Metode Sorogan & Bandongan Interaktif',
                    'Praktek Da\'i & Khitobah 3 Bahasa',
                    'Ijazah Pesantren & Sertifikat Kemampuan Bahasa Arab',
                ],
                'icon' => 'fa-book-quran',
                'color' => '#198754',
            ],
        ];

        $alurSteps = [
            ['no' => 1, 'title' => 'Registrasi Akun', 'desc' => 'Calon santri membuat akun PSB dengan mengisi nama, email/username, dan nomor handphone.', 'icon' => 'fa-user-plus'],
            ['no' => 2, 'title' => 'Login ke Sistem', 'desc' => 'Masuk ke dashboard calon santri menggunakan akun yang telah didaftarkan.', 'icon' => 'fa-right-to-bracket'],
            ['no' => 3, 'title' => 'Isi Data Calon Santri', 'desc' => 'Lengkapi biodata diri mulai dari NISN, NIK, tanggal lahir hingga alamat domisili.', 'icon' => 'fa-id-card'],
            ['no' => 4, 'title' => 'Isi Data Orang Tua/Wali', 'desc' => 'Isi identitas ayah, ibu, dan wali secara lengkap beserta kontak yang dapat dihubungi.', 'icon' => 'fa-users'],
            ['no' => 5, 'title' => 'Pilih Jalur Pendidikan', 'desc' => 'Wajib memilih satu dari 3 pilihan: MTs MIC, MA MIC, atau Tahfidz MIC.', 'icon' => 'fa-school'],
            ['no' => 6, 'title' => 'Upload Dokumen', 'desc' => 'Unggah 5 dokumen persyaratan utama dalam format JPG, JPEG, PNG, atau PDF.', 'icon' => 'fa-cloud-arrow-up'],
            ['no' => 7, 'title' => 'Submit Pendaftaran', 'desc' => 'Kirim formulir pendaftaran. Sistem akan menghasilkan nomor pendaftaran otomatis.', 'icon' => 'fa-paper-plane'],
            ['no' => 8, 'title' => 'Verifikasi Admin', 'desc' => 'Panitia PSB memeriksa kelengkapan dan keabsahan berkas calon santri.', 'icon' => 'fa-user-check'],
            ['no' => 9, 'title' => 'Seleksi & Tes Masuk', 'desc' => 'Mengikuti tes akademik, baca Al-Qur\'an, dan wawancara sesuai jadwal.', 'icon' => 'fa-clipboard-check'],
            ['no' => 10, 'title' => 'Pengumuman Hasil', 'desc' => 'Melihat status kelulusan di dashboard dan mengunduh bukti pendaftaran/kelulusan.', 'icon' => 'fa-bullhorn'],
        ];

        $persyaratan = [
            ['title' => 'Pas Foto Resmi', 'desc' => 'Ukuran 3x4 berwarna terbaru dengan latar belakang merah atau biru (format JPG/PNG/PDF, maks 3MB).', 'icon' => 'fa-image'],
            ['title' => 'Akta Kelahiran', 'desc' => 'Scan/foto jelas lembar Akta Kelahiran asli dari Disdukcapil.', 'icon' => 'fa-file-shield'],
            ['title' => 'Kartu Keluarga (KK)', 'desc' => 'Scan/foto Kartu Keluarga terbaru yang mencantumkan nama calon santri.', 'icon' => 'fa-people-roof'],
            ['title' => 'Ijazah / SKL', 'desc' => 'Cukup salah satu: scan Ijazah asli atau Surat Keterangan Lulus (SKL) resmi dari sekolah asal.', 'icon' => 'fa-file-lines'],
            ['title' => 'Nilai Rapor Terakhir', 'desc' => 'Scan lembar nilai rapor semester terakhir yang dilegalisir sekolah asal.', 'icon' => 'fa-file-circle-check'],
        ];

        $jadwal = [
            [
                'gelombang' => 'Gelombang 1 (Jalur Prestasi & Reguler Awal)',
                'pendaftaran' => '01 Oktober 2026 - 31 Desember 2026',
                'verifikasi' => '01 November 2026 - 05 Januari 2027',
                'tes' => '10 Januari 2027',
                'pengumuman' => '15 Januari 2027',
                'status' => 'Sedang Dibuka',
                'active' => true,
            ],
            [
                'gelombang' => 'Gelombang 2 (Jalur Reguler)',
                'pendaftaran' => '01 Februari 2027 - 30 April 2027',
                'verifikasi' => '01 Maret 2027 - 05 Mei 2027',
                'tes' => '10 Mei 2027',
                'pengumuman' => '15 Mei 2027',
                'status' => 'Segera Hadir',
                'active' => false,
            ],
        ];

        $faq = [
            [
                'q' => 'Apa saja pilihan Jalur Pendidikan yang tersedia di PSB MIC?',
                'a' => 'Pondok Pesantren Muslimin Indonesia Center (MIC) menyediakan 3 pilihan Jalur Pendidikan utama: MTs MIC (Madrasah Tsanawiyah), MA MIC (Madrasah Aliyah), dan Tahfidz MIC. Calon santri wajib memilih salah satu jalur pendidikan saat mendaftar.',
            ],
            [
                'q' => 'Bagaimana cara mendapatkan Nomor Pendaftaran?',
                'a' => 'Nomor pendaftaran dibuat otomatis oleh sistem (contoh: PSB-2026-001) setelah Anda melengkapi seluruh data diri, data orang tua/wali, memilih Jalur Pendidikan, mengunggah seluruh dokumen wajib, dan menekan tombol Submit Pendaftaran.',
            ],
            [
                'q' => 'Apa yang harus dilakukan jika dokumen ditolak oleh Admin?',
                'a' => 'Jika ada dokumen yang ditolak, Admin akan menyertakan alasan penolakan (misalnya foto buram). Anda dapat melihat alasan tersebut di menu Dokumen Persyaratan pada dashboard calon santri dan langsung mengunggah ulang dokumen perbaikan.',
            ],
            [
                'q' => 'Apakah calon santri wajib tinggal di asrama (mondok)?',
                'a' => 'Ya, seluruh santri dan santri MIC mengikuti program kepesantrenan terpadu dengan tinggal di asrama pondok pesantren untuk mendukung pembentukan karakter, tahfidz, dan kemandirian.',
            ],
            [
                'q' => 'Bagaimana jika belum memiliki Ijazah karena belum lulus?',
                'a' => 'Calon santri dapat mengunggah Surat Keterangan Lulus (SKL) sementara atau Surat Keterangan Aktif Belajar kelas akhir dari kepala sekolah asal.',
            ],
        ];

        $stats = [
            'total_santri' => '1.500+',
            'tahun_berdiri' => '1998',
            'alumni_sukses' => '98%',
            'pengajar_ahli' => '85+',
        ];

        return view('public.index', compact('jalurList', 'alurSteps', 'persyaratan', 'jadwal', 'faq', 'stats'));
    }

    public function informasi()
    {
        return view('public.informasi');
    }

    public function persyaratan()
    {
        return view('public.persyaratan');
    }

    public function alur()
    {
        return view('public.alur');
    }

    public function jadwal()
    {
        return view('public.jadwal');
    }

    public function faq()
    {
        return view('public.faq');
    }
}
