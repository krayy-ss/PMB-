# Hasil Pengujian PMB MIC

Dokumen ini mencatat hasil pengujian otomatis terkini. Seluruh pengujian
dijalankan melalui endpoint HTTP aplikasi, menggunakan database uji SQLite
`:memory:` (RefreshDatabase + seeder) dan disk `local`/`public` yang di-fake.

## Informasi Pelaksanaan

| Item | Keterangan |
|---|---|
| Tanggal pengujian | 18 November 2026 |
| Perintah | `php artisan test --compact` |
| Berkas uji | `tests/Feature/PmbBlackBoxTest.php`, `PmbMicTest.php`, `PasswordResetTest.php`, `EmailOtpFailureTest.php`, `AdminMonitoringTest.php`, `KepalaSekolahLaporanTest.php`, `SweetAlertNotificationTest.php` |
| PHP | 8.5.5 |
| Database uji | SQLite `:memory:` |
| Hasil akhir | **94 test lulus, 768 assertion, 0 gagal** |
| PmbBlackBoxTest | 36 test lulus, 325 assertion |
| PmbMicTest | 14 test lulus, 198 assertion |
| PasswordResetTest | 6 test lulus, 55 assertion |
| EmailOtpFailureTest | 7 test lulus, 35 assertion |
| AdminMonitoringTest | 7 test lulus, 39 assertion |
| KepalaSekolahLaporanTest | 9 test lulus, 56 assertion |
| SweetAlertNotificationTest | 13 test lulus, 58 assertion |

## Ringkasan Skenario Black-Box

| No | Skenario | Status |
|---:|---|---|
| 1 | Registrasi tanpa nomor WhatsApp | PASS |
| 2 | Registrasi dengan email sudah terdaftar | PASS |
| 3 | Verifikasi email dengan OTP salah atau kedaluwarsa | PASS |
| 4 | Login dengan akun tidak valid | PASS |
| 5 | Validasi NISN dan NIK | PASS |
| 6 | Validasi tanggal lahir | PASS |
| 7 | Usia MTs MIC di bawah 12 tahun | PASS |
| 8 | Usia MTs MIC tepat 12 tahun | PASS |
| 9 | Usia MTs MIC tepat 15 tahun | PASS |
| 10 | Usia MTs MIC di atas 15 tahun | PASS |
| 11 | Usia MA MIC di bawah 15 tahun | PASS |
| 12 | Usia MA MIC tepat 15 tahun | PASS |
| 13 | Usia MA MIC tepat 21 tahun | PASS |
| 14 | Usia MA MIC di atas 21 tahun | PASS |
| 15 | Tahfidz MIC tanpa batasan usia | PASS |
| 16 | Usia dihitung dari selisih tahun penerimaan dan tahun lahir | PASS |
| 17 | Kesesuaian ijazah dengan jenjang pendidikan | PASS |
| 18 | Unggah dokumen format benar dan salah | PASS |
| 19 | Unggah dokumen melebihi batas ukuran | PASS |
| 20 | Penguncian dokumen setelah diunggah | PASS |
| 21 | Pembukaan akses unggah ulang oleh admin | PASS |
| 22 | Pencegahan akses dokumen tanpa izin | PASS |
| 23 | Pencegahan pengiriman formulir belum lengkap | PASS |
| 24 | Pencegahan nomor pendaftaran ganda | PASS |
| 25 | Pencegahan seleksi sebelum dokumen terverifikasi | PASS |
| 26 | Validasi nilai seleksi | PASS |
| 27 | Hak akses Admin dan Super Admin | PASS |
| 28 | Laporan dan ekspor PDF | PASS |
| 29 | Notifikasi dan feedback sistem | PASS |

## Pengujian Tambahan yang Relevan

| Pengujian | Status | Cakupan |
|---|---|---|
| Super Admin mengelola tahun ajaran di database | PASS | Tambah tahun, konfirmasi aktivasi, hanya satu tahun aktif, admin biasa ditolak (403) |
| Snapshot tahun penerimaan | PASS | Tahun aktif berubah, pendaftaran lama tetap memakai tahun lamanya, pendaftaran baru memakai tahun baru |
| Filter laporan per tahun penerimaan | PASS | Data terfilter dan header cetak mengikuti tahun yang dipilih |
| OTP mengikuti konfigurasi dan sekali pakai | PASS | Masa berlaku dari config, kode disimpan sebagai hash, data OTP dibersihkan setelah verifikasi |
| Cooldown kirim ulang OTP | PASS | Kirim ulang langsung ditolak, setelah cooldown kode baru dikirim ke email akun yang sama |
| Registrasi saat email gagal | PASS | Tidak menampilkan pesan berhasil, hanya peringatan; tidak ada kode aktif tersimpan |
| Kirim ulang saat email gagal | PASS | Kode lama yang masih berlaku tetap utuh; pesan error tidak memuat detail SMTP |
| Halaman verifikasi jujur | PASS | "Kode telah dikirim" hanya muncul bila ada kode aktif; selain itu tampil peringatan |
| Reset kata sandi saat email gagal | PASS | Tidak menampilkan pesan berhasil; kolom OTP reset kembali kosong |
| Log aman | PASS | Username, App Password, dan alamat email disamarkan; kode OTP tidak pernah dicatat |
| Notifikasi admin saat OTP gagal | PASS | Admin aktif menerima notifikasi "Pengiriman OTP Gagal" berisi akun terdampak dan kategori kegagalan, tanpa kode OTP atau kredensial |
| Notifikasi admin saat pendaftar baru | PASS | Admin menerima notifikasi "Pendaftar Baru" berisi nama dan email calon santri |
| Halaman pemantauan email | PASS | Menampilkan status berhasil/gagal, kategori kegagalan, filter status/jenis, dan tidak menampilkan kode OTP |
| Log aktivitas global | PASS | Menampilkan seluruh `activity_logs` dengan filter aksi, pengguna, dan pencarian |
| Hak akses admin | PASS | Calon murid yang mencoba membuka halaman pemantauan dialihkan ke dashboard-nya |
| Perubahan email wajib password dan verifikasi ulang | PASS | Password saat ini wajib, email baru harus diverifikasi ulang |
| Activity log | PASS | Aksi admin, verifikasi, penolakan, seleksi, dan perubahan tahun ajaran tercatat |
| Transisi status di luar alur | PASS | Status tidak dapat melompat |
| Login terkunci setelah percobaan gagal | PASS | Batas percobaan dan penguncian sementara berlaku |
| Laporan Kepala Sekolah default | PASS | Memakai tahun ajaran aktif dan hanya menghitung pendaftaran pada tahun tersebut |
| Filter tahun ajaran laporan | PASS | Memilih tahun lain mengubah total, rekap jalur, dan rekap status |
| Filter rentang tanggal laporan | PASS | Batas tanggal membatasi data; tanggal terbalik ditukar otomatis |
| Rekapitulasi jalur dan status | PASS | Angka total, diterima, ditolak, dokumen, verifikasi, dan seleksi dihitung dari database |
| Periode tanpa data | PASS | Layar, halaman cetak, dan PDF menampilkan informasi "Belum ada data" |
| Cetak dan PDF sesuai periode | PASS | Judul mencantumkan periode, isi sama dengan layar, nama berkas memuat tahun |
| Hak akses Kepala Sekolah | PASS | Hanya rute GET; admin dan calon murid dialihkan ke dashboard masing-masing |
| SweetAlert2 berhasil | PASS | Flash `success` tampil sebagai pop-up ikon berhasil dengan judul "Berhasil" |
| SweetAlert2 gagal | PASS | Flash `error` tampil sebagai ikon gagal, bukan pesan berhasil |
| SweetAlert2 peringatan | PASS | Flash `warning` tampil dengan judul "Perhatian" |
| SweetAlert2 validasi | PASS | Error validasi backend tampil sebagai daftar pesan pada satu pop-up |
| SweetAlert2 semua role | PASS | Calon murid, admin, dan Kepala Sekolah memakai pustaka dan partial yang sama |
| Konfirmasi tindakan penting | PASS | Logout, submit pendaftaran, unggah dokumen, verifikasi dokumen, seleksi, aktivasi tahun ajaran, dan status akun memakai `data-confirm` |
| Tidak ada notifikasi ganda | PASS | Layout lama tidak lagi memuat alert Bootstrap; pustaka SweetAlert2 dimuat satu kali |

## Verifikasi Tambahan pada MySQL dan SMTP (16–17 November 2026)

Setelah MySQL XAMPP dijalankan, aplikasi diuji langsung pada database asli
`pmb_mic`, dan pengiriman email diuji melalui penangkap SMTP lokal.

| Pemeriksaan | Hasil |
|---|---|
| `php artisan migrate --force` pada MySQL | 2 migration baru berhasil (`tahun_ajarans`, `tahun_penerimaan`) |
| Backfill tahun penerimaan | 14 pendaftaran terisi 2026; 0 baris kosong |
| Halaman Super Admin Tahun Ajaran | HTTP 200, menampilkan 2026/2027 dan 14 data |
| Halaman admin (dashboard, verifikasi dokumen, calon murid, laporan, cetak, PDF) | HTTP 200; PDF 922 KB |
| Halaman calon murid (dashboard, data diri, pendaftaran, dokumen, ringkasan) | HTTP 200 |
| Registrasi baru + pengiriman OTP | Email OTP benar-benar diterima penangkap SMTP |
| Verifikasi kode OTP dari email | Berhasil, diarahkan ke dashboard calon murid |
| OTP sekali pakai | Hash OTP kosong setelah verifikasi berhasil |
| Snapshot tahun pada draft baru | `tahun_penerimaan = 2026` |
| Data uji | Dihapus kembali; jumlah user/pendaftaran sama seperti sebelum uji |
| Registrasi nyata dengan SMTP Gmail (17 November 2026) | Email OTP diterima server Gmail tanpa error; log mencatat `otp.dikirim`; masa berlaku 15 menit |
| `php artisan pmb:uji-email` | Menampilkan konfigurasi aktif dan diagnosis kegagalan tanpa membocorkan kredensial |
| Pengiriman email uji via SMTP Gmail (18 November 2026) | Email uji biasa dan dua email OTP asli (`EmailVerificationMail`, `PasswordResetMail`) diterima server Gmail tanpa error |
| Verifikasi OTP oleh pengguna nyata (18 November 2026) | Akun `nugrohoadhims@gmail.com` berhasil terverifikasi pukul 02:21:38; hash OTP terhapus setelah dipakai |
| Antrean email | Email OTP dikirim sinkron, bukan lewat antrean; tabel `jobs`, `job_batches`, `failed_jobs` tersedia |
| Queue worker | `php artisan queue:work --stop-when-empty` berjalan normal (`Worker STOPPED Queue empty`) |

Pengujian awal memakai penangkap SMTP lokal pada `127.0.0.1:1025`. Setelah itu
aplikasi diuji dengan SMTP Gmail asli (`smtp.gmail.com:587`, STARTTLS) dan email
OTP benar-benar diterima oleh server Gmail.

## Catatan Penting

- **Pengiriman OTP sudah terbukti sampai kotak surat dan dipakai pengguna nyata**
  melalui SMTP Gmail asli (`smtp.gmail.com:587`): akun `nugrohoadhims@gmail.com`
  berhasil terverifikasi pada 18 November 2026 pukul 02:21:38. Keterbatasan yang
  tersisa: kuota pengiriman harian Gmail, email bisa masuk folder spam, dan
  alamat pengirim masih memakai akun Gmail tersebut, belum domain `@mic.sch.id`.
- **Database MySQL aplikasi kini tersedia** dan migration sudah dijalankan.
  Pengujian otomatis tetap memakai SQLite `:memory:` agar tidak menyentuh data
  asli.
- Pengujian antarmuka manual di browser tidak dijalankan; tampilan diverifikasi
  melalui respons HTTP otomatis.
