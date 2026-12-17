# Laporan Perbaikan Sistem PMB MIC

Tanggal: 12 November 2026
Lingkup: perbaikan di tempat (in-place) pada aplikasi Laravel PMB MIC yang sudah ada,
tanpa membangun ulang dan tanpa mengubah desain utama.

---

## 1. File yang Diperbaiki / Ditambahkan

### Model
- `app/Models/CalonMurid.php` — validasi usia, jenjang pendidikan, kelengkapan data.
- `app/Models/Pendaftaran.php` — transisi status, syarat dokumen, generator nomor.
- `app/Models/DokumenPersyaratan.php` — status kunci, URL privat, riwayat dokumen.
- `app/Models/ActivityLog.php` *(baru)* — pencatatan aktivitas.
- `app/Models/DokumenHistory.php` *(baru)* — riwayat perubahan dokumen.
- `app/Models/User.php` — helper status akun, super admin, dan verifikasi.

### Controller & Service
- `app/Http/Controllers/AuthController.php` — registrasi tanpa WhatsApp, OTP, ganti email.
- `app/Http/Controllers/CalonMuridController.php` — data diri, unggah dokumen, submit, profil.
- `app/Http/Controllers/AdminController.php` — verifikasi, seleksi, laporan, PDF, activity log.
- `app/Http/Controllers/DokumenController.php` *(baru)* — penyajian dokumen privat terotorisasi.
- `app/Services/EmailVerificationService.php` *(baru)* — OTP + tautan verifikasi email.

### Perintah & Konfigurasi
- `app/Console/Commands/PmbMoveDocumentsToPrivateStorage.php` *(baru)* - migrasi dokumen lama ke disk privat.
- `app/Console/Commands/PmbUjiEmail.php` *(baru)* - `pmb:uji-email` untuk menguji konfigurasi SMTP dan menampilkan penyebab kegagalan.
- `config/pmb.php` *(baru)* — tahun penerimaan awal, pengaturan OTP, batas usia, syarat jenjang.
- `routes/web.php` — rute dokumen privat, PDF, admin, super admin.
- `.env` dan `.env.example` — SMTP, tahun penerimaan, akun aplikasi non-root.
- `composer.json` / `composer.lock` — `barryvdh/laravel-dompdf` untuk PDF asli.

### Migration
- `2026_11_12_000001_add_jenjang_pendidikan_sebelumnya_to_calon_murids_table.php`
- `2026_11_12_000002_create_dokumen_histories_table.php`
- `2026_11_12_000003_create_activity_logs_table.php`
- `2026_11_12_000004_create_pmb_counters_table.php`
- `2026_11_12_000005_add_unique_indexes_to_calon_murids_table.php`
- `2026_11_12_000006_normalisasi_prefix_nomor_pendaftaran.php`
- `2026_11_12_000007_selesaikan_nomor_pendaftaran_lama.php`
- `2026_11_16_000001_create_tahun_ajarans_table.php`
- `2026_11_16_000002_add_tahun_penerimaan_to_pendaftarans_table.php`

### Tampilan
- `resources/views/auth/register.blade.php`
- `resources/views/calon-murid/data-diri.blade.php`
- `resources/views/calon-murid/pendaftaran.blade.php`
- `resources/views/calon-murid/dokumen.blade.php`
- `resources/views/calon-murid/profil.blade.php`
- `resources/views/admin/verifikasi/*`
- `resources/views/admin/pendaftaran/*`
- `resources/views/admin/laporan/index.blade.php`
- `resources/views/admin/laporan/pdf.blade.php`
- `resources/views/admin/laporan/cetak.blade.php`
- `resources/views/admin/laporan/_tanda_tangan.blade.php`
- `resources/views/admin/super/tahun-ajaran.blade.php`
- `resources/views/auth/verify-email.blade.php`

### Pengujian & Verifikasi
- `tests/Feature/PmbBlackBoxTest.php` — skenario black-box wajib + pengujian tambahan.
- `tests/Feature/PmbMicTest.php` — regression test fitur lama + pengujian tahun ajaran/OTP.
- `verify_system.php` — pemeriksaan integritas sistem (format nomor, dokumen, seleksi).
- `docs/HASIL_PENGUJIAN.md` *(baru)* — laporan rinci hasil pengujian.
- `docs/LAPORAN_PERBAIKAN.md` *(baru)* — dokumen ini.

---

## 2. Kekurangan yang Diperbaiki

| Kekurangan sebelumnya | Perbaikan |
|---|---|
| Registrasi masih meminta nomor WhatsApp/HP | Registrasi hanya nama, email, password, konfirmasi password; nomor HP diisi di Data Diri dan Orang Tua/Wali |
| Email belum terverifikasi OTP/tautan | OTP 6 digit (hash, kedaluwarsa sesuai konfigurasi, batas percobaan, cooldown kirim ulang) + tautan bertanda tangan |
| Ganti email tanpa verifikasi ulang | Wajib password saat ini, lalu OTP ke email baru; sesi logout dan email harus diverifikasi ulang |
| NISN/NIK tidak divalidasi ketat | NISN tepat 10 digit, NIK tepat 16 digit, unik per pendaftar, error jelas |
| Tanggal lahir masa depan bisa lolos | Ditolak dengan validasi `before_or_equal:today` |
| Batas usia tidak terpusat/berbasis JS | Batas usia di `config/pmb.php`, dihitung backend dengan rumus `Usia = Tahun Penerimaan - Tahun Lahir` (bulan/tanggal diabaikan) |
| Usia 15 tidak konsisten antar jalur | Usia 15 valid untuk MTs MIC dan MA MIC |
| Jenjang pendidikan sebelumnya tidak terstruktur | Field `jenjang_pendidikan_sebelumnya` + validasi SD/MI → MTs, SMP/MTs → MA |
| Tahfidz bisa kehilangan syarat administrasi | Tahfidz tanpa batas usia, tetapi tetap wajib data dan 5 dokumen |
| Dokumen disimpan di disk publik | Disimpan di disk privat; akses via controller dengan otorisasi owner/admin/kepala sekolah |
| Dokumen bisa diunggah ulang tanpa izin | Cek kunci sebelum validasi/penyimpanan file; unggah ulang hanya setelah admin membuka akses |
| File lama tertimpa tanpa jejak | File lama diarsipkan, versi baru disimpan, riwayat dicatat di `dokumen_histories` |
| Submit bisa dilakukan saat data/dokumen kurang | Submit ditolak; cek data diri, orang tua/wali, jalur, dan 5 dokumen wajib |
| Nomor pendaftaran berpotensi ganda | Counter terkunci dalam transaksi DB, format `PSB-YYYY-NNN`, unique index |
| Seleksi bisa dilakukan sebelum dokumen lengkap | Wajib 5 dokumen disetujui dan status tahap seleksi |
| Hasil seleksi bisa diisi tanpa nilai | Nilai wajib 0–100 dan wajib ada sebelum Diterima/Ditolak |
| Transisi status bisa melompat | Peta transisi status ketat di `Pendaftaran::TRANSISI_STATUS` |
| Super Admin tidak benar-benar eksklusif | Middleware khusus Super Admin (403) untuk pengelolaan akun admin |
| Password/akun demo lemah | Password di-hash, batas percobaan login, akun terkunci sementara |
| Aplikasi memakai akun root database | User MySQL khusus `pmb_mic_app` dengan hak terbatas |
| Verifikasi/tolak/buka dokumen tidak tercatat | `activity_logs` mencatat user, waktu, aksi, dan perubahan |
| Email hanya masuk `log` | SMTP dikonfigurasi; kegagalan pengiriman ditangani dengan pesan umum |
| Laporan tidak bisa difilter & PDF tidak nyata | Filter jalur/status/hasil, rekapitulasi, PDF dibuat DomPDF dari data DB |
| Nomor lama berprefix `PMB-` | Migrasi normalisasi ke `PSB-` yang aman terhadap bentrok |

---

## 3. Fitur yang Ditambahkan / Ditingkatkan

1. **Registrasi ringkas** — nama, email, password saja; verifikasi email OTP + tautan.
2. **Verifikasi ulang saat ganti email** — password saat ini + OTP ke email baru.
3. **Validasi identitas** — NISN 10 digit, NIK 16 digit, unik, pesan error per field.
4. **Aturan usia terpusat** — MTs 12–15, MA 15–21, Tahfidz tanpa batas, memakai selisih tahun penerimaan dan tahun lahir tanpa acuan bulan/tanggal.
5. **Validasi jenjang pendidikan** — SD/MI untuk MTs, SMP/MTs untuk MA, pesan alasan jelas.
6. **Penyimpanan dokumen privat** — disk `local`, URL terproteksi, unduhan terotorisasi.
7. **Siklus kunci dokumen** — unggah → kunci → verifikasi → tolak/buka → unggah ulang → kunci.
8. **Riwayat dokumen** — aksi, catatan, admin pelaksana, dan waktu tersimpan.
9. **Pencegahan submit tidak lengkap** — validasi backend menyeluruh sebelum nomor dibuat.
10. **Nomor pendaftaran aman** — counter baris terkunci + transaksi + unique index.
11. **Alur seleksi berlapis** — dokumen lengkap → seleksi → nilai 0–100 → hasil.
12. **Transisi status terkontrol** — mencegah lompat status dan status tidak sah.
13. **Activity log** — verifikasi/tolak/buka dokumen, lanjut seleksi, nilai, hasil.
14. **Super Admin eksklusif** — pengelolaan akun admin hanya oleh Super Admin.
15. **Keamanan login** — hash password, batas percobaan, penguncian sementara.
16. **SMTP** — email verifikasi melalui SMTP, bukan hanya log; error tidak membocorkan konfigurasi.
17. **Laporan & PDF** — filter, rekapitulasi pendaftar/diterima/ditolak, ekspor PDF dari DB.
18. **Perintah migrasi dokumen lama** — `php artisan pmb:dokumen-privat` memindahkan file publik lama.

---

## 4. Pengujian yang Lulus

| Pengujian | Hasil |
|---|---|
| `php artisan test tests/Feature/PmbBlackBoxTest.php --compact` | **36/36 lulus**, 325 assertion |
| `php artisan test tests/Feature/PmbMicTest.php --compact` | **14/14 lulus**, 198 assertion |
| `php artisan test --compact` (seluruh suite) | **52/52 lulus**, 525 assertion |
| `php -l` pada file PHP yang diubah | **0 error sintaks** |
| `php artisan route:list` | **64 rute** berhasil dimuat |
| `php artisan migrate:fresh --seed` (SQLite `:memory:`) | Seluruh migration dan seeder berhasil |
| `php artisan migrate --force` (MySQL `pmb_mic`) | 2 migration baru berhasil, 14 pendaftaran terisi tahun penerimaan |
| Uji HTTP pada MySQL (admin, Super Admin, calon murid, laporan, PDF) | Semua halaman utama **HTTP 200**, PDF 922 KB |
| Uji registrasi + OTP melalui penangkap SMTP lokal | Email OTP diterima, verifikasi berhasil, hash OTP terhapus |
| Pemeriksaan referensi `dev_otp` / `tanggalPerhitunganUsia` | Tidak ada sisa referensi |

Rincian tiap skenario (langkah, data, hasil diharapkan, hasil aktual) ada di
`docs/HASIL_PENGUJIAN.md`.

---

## 5. Pengujian yang Gagal / Tidak Dijalankan

- **Gagal:** tidak ada. Seluruh 52 test lulus pada database uji SQLite `:memory:`.
- **Sudah dijalankan — migration MySQL:** setelah MySQL XAMPP aktif,
  `php artisan migrate --force` dijalankan pada database `pmb_mic`. Dua migration
  baru berhasil dan backfill mengisi `tahun_penerimaan` untuk 14 pendaftaran.
- **Sudah dijalankan — pengiriman OTP nyata:** registrasi baru dilakukan melalui
  HTTP, email OTP benar-benar diterima penangkap SMTP lokal pada
  `127.0.0.1:1025`, lalu kode dari email dipakai untuk verifikasi dan berhasil.
  Hash OTP langsung kosong setelah verifikasi. Ini membuktikan transport email
  dan alur OTP bekerja, **bukan** pengiriman ke SMTP produksi.
- **Belum dijalankan — pengiriman ke SMTP produksi:** kredensial SMTP sekolah
  belum tersedia, sehingga pengiriman ke Gmail/server sekolah belum diuji.
- **Belum dijalankan — pengujian antarmuka manual di browser.** Tampilan diuji
  melalui respons HTTP otomatis pada MySQL (semua halaman utama HTTP 200).

---

## 6. Konfirmasi yang Dibutuhkan dari Sekolah

1. **Pengelola tahun ajaran.** Tahun penerimaan kini disimpan di tabel
   `tahun_ajarans` dan diubah oleh Super Admin melalui menu **Tahun Ajaran**.
   Mohon konfirmasi siapa yang berwenang mengaktifkan tahun baru setiap periode.
   `PMB_TAHUN_PENERIMAAN` hanya menjadi nilai awal bila tabel belum berisi data.
2. **Usia 15 tahun.** Apakah usia tepat 15 tahun memang boleh memilih MTs MIC
   maupun MA MIC? (Saat ini keduanya diperbolehkan.)
3. **Syarat Tahfidz MIC.** Apakah Tahfidz cukup memakai 5 dokumen yang sama,
   atau ada dokumen tambahan (mis. sertifikat hafalan/tes baca Al-Qur'an)?
4. **Ambang kelulusan.** Nilai 0–100 sudah divalidasi, tetapi belum ada nilai
   minimum kelulusan. Berapa ambang nilai dan apakah nilai 0 boleh dinyatakan
   Diterima?
5. **Kredensial SMTP produksi.** Saat ini aplikasi memakai Gmail
   (`smtp.gmail.com:587`, App Password) dan pengiriman sudah diuji berhasil.
   Mohon konfirmasi apakah tetap memakai Gmail atau pindah ke email resmi
   sekolah, karena alamat pengirim (`From`) harus sesuai akun SMTP yang dipakai.
   Kuota Gmail gratis juga terbatas dan email berisiko masuk folder spam.
6. **Migrasi dokumen lama.** Kapan `php artisan pmb:dokumen-privat` dijalankan
   di server produksi? Setelah dijalankan, dokumen lama tidak lagi dapat diakses
   lewat URL publik.
7. **Status `Selesai`.** Apakah status akhir ini boleh dibuka/diubah kembali
   oleh admin, atau bersifat final? (Saat ini final.)
8. **Format nomor pendaftaran.** Apakah `PSB-YYYY-NNN` dan penomoran yang
   di-reset tiap tahun sudah sesuai kebijakan sekolah?
9. **Kebijakan NISN/NIK unik.** Saat ini keunikan berlaku global lintas tahun
   ajaran. Apakah pendaftar ulang di tahun berbeda boleh memakai NISN/NIK yang
   sama?
10. **Akun & password default.** Mohon ganti `ADMIN_PASSWORD`,
    `SUPER_ADMIN_PASSWORD`, dan password user MySQL `pmb_mic_app` sebelum
    aplikasi dipakai produksi.

---

## 7. Perbaikan Lanjutan — 16 November 2026

| Area | Perubahan |
|---|---|
| Perhitungan usia | Rumus resmi `Usia = Tahun Penerimaan - Tahun Lahir`; bulan, tanggal lahir, dan tanggal pengisian formulir tidak dipakai. Method lama berbasis 1 Juli dihapus. |
| Tahun ajaran | Tabel `tahun_ajarans` + model `TahunAjaran`; menu Super Admin untuk menambah dan mengaktifkan tahun; konfirmasi wajib bila sudah ada pendaftaran. |
| Snapshot data | Setiap `pendaftarans` menyimpan `tahun_penerimaan`; nomor pendaftaran baru memakai snapshot tahun pendaftaran, bukan config. Data lama tidak berubah saat tahun aktif diganti. |
| Validasi jalur | Validasi usia dan jenjang pendidikan memakai tahun penerimaan snapshot pendaftaran; SD/MI → MTs MIC, SMP/MTs → MA MIC, Tahfidz terbuka. |
| OTP | Email dikirim sinkron ke email akun; kode hanya disimpan sebagai hash; masa berlaku, cooldown, batas percobaan, dan batas kirim ulang dapat dikonfigurasi; tidak ada lagi `dev_otp` di tampilan/log. |
| Audit | Pengiriman OTP berhasil/gagal, verifikasi berhasil/gagal, perubahan tahun ajaran, dan aktivitas admin dicatat pada `activity_logs`. |
| Laporan | Filter dan header laporan/cetak/PDF memakai `tahun_penerimaan` dari data pendaftaran; tidak lagi memakai tahun dari config. |
| Pengujian | 52 test lulus (525 assertion) pada SQLite `:memory:`; cakupan baru untuk tahun ajaran DB, snapshot, filter laporan, OTP configurable, single-use, dan cooldown kirim ulang. |

---

## 8. Perbaikan Lanjutan - 17-18 November 2026 (Email & OTP)

| Area | Perubahan |
|---|---|
| Reset kata sandi | Alur baru `Lupa Password?` → kode OTP ke email akun → verifikasi → kata sandi baru. Tautan lama yang hanya berupa `alert` diganti rute `/lupa-password` dan `/reset-password`. |
| Keamanan OTP reset | Kode disimpan sebagai hash, berlaku 15 menit, sekali pakai, batas 5 percobaan, cooldown 60 detik, maksimal 5 kirim per jam, dan tercatat pada `activity_logs`. |
| Gmail API (OAuth2) | Transport `App\Mail\Transport\GmailApiTransport`, mailer `gmail-api` pada `config/mail.php`, perintah `php artisan gmail:oauth`, serta aplikasi memakai `google/apiclient`. Belum diaktifkan; SMTP tetap dipakai. Panduan: `docs/PANDUAN_GMAIL_API.md`. |
| Diagnostik email | `php artisan pmb:uji-email <tujuan> [--otp]` kini menampilkan konfigurasi mailer, status antrean (`jobs`, `failed_jobs`), kategori kegagalan, dan saran perbaikan tanpa membocorkan kredensial. |
| Penanganan kegagalan | Kelas baru `App\Support\MailFailure` mengelompokkan kegagalan (autentikasi, koneksi, timeout, TLS, ditolak) dan menyamarkan username, App Password, serta alamat email pada log. |
| Konsistensi status OTP | Jika pengiriman gagal, kondisi OTP sebelumnya dipulihkan sehingga kode lama yang masih berlaku tidak hilang dan pengguna tidak terkunci cooldown. |
| Kejujuran UI | Registrasi/kirim ulang/reset yang gagal menampilkan peringatan dengan sebab yang aman. Halaman verifikasi hanya menulis "kode telah dikirim" bila benar-benar ada kode aktif. |
| Antrean | Email OTP dikirim sinkron (`Mail::to()->send()`), bukan lewat antrean, agar status berhasil/gagal akurat. Tabel `jobs`, `job_batches`, dan `failed_jobs` sudah tersedia dan worker terbukti berjalan. Petunjuk worker ada di `docs/PANDUAN_EMAIL_OTP.md`. |
| Verifikasi nyata | SMTP Gmail (`smtp.gmail.com:587`) berhasil mengirim email uji dan dua email OTP asli. Akun `nugrohoadhims@gmail.com` terverifikasi pada 18 November 2026 pukul 02:21:38. |
| Pengujian | 65 test lulus (615 assertion), termasuk `PasswordResetTest` (6) dan `EmailOtpFailureTest` (7). |

### Berkas baru pada pembaruan ini

- `app/Support/MailFailure.php`
- `app/Mail/PasswordResetMail.php`
- `app/Mail/Transport/GmailApiTransport.php`
- `app/Console/Commands/GmailOAuth.php`
- `app/Http/Controllers/PasswordResetController.php`
- `resources/views/emails/password-reset.blade.php`
- `resources/views/auth/forgot-password.blade.php`
- `resources/views/auth/reset-password.blade.php`
- `database/migrations/2026_11_17_000001_add_password_reset_otp_to_users_table.php`
- `docs/PANDUAN_EMAIL_OTP.md`
- `docs/PANDUAN_GMAIL_API.md`
- `tests/Feature/PasswordResetTest.php`
- `tests/Feature/EmailOtpFailureTest.php`

### Berkas yang disesuaikan

- `app/Services/EmailVerificationService.php`, `app/Http/Controllers/AuthController.php`
- `app/Console/Commands/PmbUjiEmail.php`, `app/Providers/AppServiceProvider.php`
- `config/mail.php`, `config/pmb.php`, `routes/web.php`, `.env`, `.env.example`
- `resources/views/auth/verify-email.blade.php`, `resources/views/auth/login.blade.php`

### Catatan operasional

- App Password Gmail bersifat rahasia dan hanya disimpan di `.env`; jangan
  di-commit. Bila dicabut, OTP akan gagal dan sistem menampilkan peringatan,
  bukan pesan berhasil.
- Email OTP tidak melalui antrean. Bila nanti ingin diantrekan, Mailable harus
  mengimplementasikan `ShouldQueue`, worker harus berjalan permanen, dan teks
  halaman harus diubah menjadi "sedang diproses".


---

## 9. Pemantauan Admin & Notifikasi - 18 November 2026

| Area | Perubahan |
|---|---|
| Notifikasi kegagalan OTP | `App\Support\AdminAlert` mengirim notifikasi in-app ke seluruh admin aktif saat OTP verifikasi atau reset kata sandi gagal dikirim. Notifikasi memuat akun terdampak dan kategori kegagalan, tanpa kode OTP maupun kredensial. |
| Notifikasi pendaftar baru | Setiap akun calon santri baru memicu notifikasi "Pendaftar Baru" untuk admin, lengkap dengan nama dan email. |
| Halaman Pemantauan Email | Rute `GET /admin/email` (`admin.email.index`) menampilkan ringkasan total/berhasil/gagal/gagal 24 jam serta riwayat `otp.dikirim`, `otp.gagal_dikirim`, `password_reset.otp_dikirim`, dan `password_reset.otp_gagal_dikirim`, dengan filter status, jenis, dan pencarian akun. |
| Log Aktivitas Global | Rute `GET /admin/aktivitas` (`admin.aktivitas.index`) menampilkan seluruh `activity_logs` dengan filter aksi, pengguna, dan pencarian keterangan. |
| Label aksi | `ActivityLog::getActionLabelAttribute` menambahkan label untuk aksi OTP, reset kata sandi, dan verifikasi email agar mudah dibaca admin. |
| Navigasi | Sidebar admin mendapat menu **Pemantauan Email** dan **Log Aktivitas**. |
| Keamanan | Kedua halaman berada dalam grup `auth` + `role:admin`. Kode OTP tidak pernah ditampilkan karena hanya tersimpan sebagai hash. |
| Pengujian | `tests/Feature/AdminMonitoringTest.php` (7 test, 39 assertion). Total suite menjadi **72 test lulus, 654 assertion**. |

### Berkas baru pada pembaruan ini

- `app/Support/AdminAlert.php`
- `resources/views/admin/email.blade.php`
- `resources/views/admin/aktivitas.blade.php`
- `tests/Feature/AdminMonitoringTest.php`

### Berkas yang disesuaikan

- `app/Models/Notification.php` (metode `sendToAdmins`)
- `app/Models/ActivityLog.php` (label aksi OTP/email)
- `app/Http/Controllers/AdminController.php` (`emailIndex`, `aktivitasIndex`)
- `app/Http/Controllers/AuthController.php`, `PasswordResetController.php`, `app/Services/EmailVerificationService.php` (pemicu notifikasi)
- `routes/web.php`, `resources/views/layouts/dashboard.blade.php`
- `docs/HASIL_PENGUJIAN.md`, `docs/PANDUAN_EMAIL_OTP.md`

---

## 10. Laporan Kepala Sekolah per Periode & SweetAlert2 - 18 November 2026

### Masalah yang ditemukan

| Masalah | Dampak |
|---|---|
| Laporan Kepala Sekolah mengabaikan tahun ajaran dan tanggal | Angka selalu seluruh data, tidak bisa ditinjau per periode |
| Ringkasan dirender sebagai query di dalam Blade | Angka tidak konsisten dan sulit diuji |
| Tombol cetak mengarah ke rute admin | Kepala Sekolah tidak dapat mencetak karena middleware role |
| Tidak ada rute cetak/PDF khusus Kepala Sekolah | Fitur cetak tidak berfungsi untuk role ini |
| Notifikasi hanya berupa alert Bootstrap | Tidak seragam, tidak ada konfirmasi tindakan berisiko |
| Konfirmasi memakai `confirm()` native | Tampilan berbeda dari identitas aplikasi |

### Perubahan laporan Kepala Sekolah

| Komponen | Keterangan |
|---|---|
| Filter tahun ajaran | Memakai tabel `tahun_ajarans` dan snapshot `pendaftarans.tahun_penerimaan`; default tahun aktif; tersedia opsi "Semua Tahun Ajaran" |
| Filter tanggal | `tanggal_mulai` dan `tanggal_akhir` memakai `tanggal_pendaftaran`; tanggal terbalik ditukar otomatis; input tidak valid diabaikan |
| Statistik | Total pendaftar, MTs, MA, Tahfidz, dokumen lengkap/belum, sedang diverifikasi, mengikuti seleksi, diterima, tidak diterima |
| Grafik | Batang CSS per bulan (atau per tahun saat memilih semua tahun) tanpa dependensi JavaScript baru |
| Rekap jalur | Total, diterima, ditolak, dan persentase per jalur |
| Rekap status | Draft, Menunggu Verifikasi, Dokumen Belum Lengkap, Dokumen Lengkap, Dalam Proses Seleksi, Selesai, Lainnya |
| Rincian | Tab pendaftaran, calon santri, dokumen, dan hasil seleksi mengikuti filter yang sama |
| Cetak/PDF | Rute `kepala-sekolah.laporan.cetak` dan `kepala-sekolah.laporan.pdf`, judul memuat periode, memakai kop dan tanda tangan yang sudah ada |
| Periode kosong | Layar, cetak, dan PDF menampilkan "Belum ada data" beserta periode yang dipilih |
| Hak akses | Tetap `auth` + `role:kepala_sekolah`; hanya rute GET, tidak ada aksi ubah/hapus |

### Perubahan SweetAlert2

| Komponen | Keterangan |
|---|---|
| Pustaka | Disimpan lokal di `public/vendor/sweetalert2/sweetalert2.all.min.js` (tanpa CDN) |
| Partial bersama | `resources/views/partials/sweetalert.blade.php` dipakai kedua layout |
| Sumber pesan | Flash `success`, `error`, `warning`, `info`, dan `$errors` dari backend |
| Prioritas | Error validasi, lalu error, warning, success, info; hanya satu pop-up per halaman |
| Keamanan | Payload dikirim dengan `@json` dan daftar error di-escape sebelum dirender |
| Konfirmasi | Atribut `data-confirm`, `data-confirm-title`, `data-confirm-yes`, `data-confirm-color` pada form |
| Form terpasang | Submit pendaftaran, unggah dokumen, setujui/tolak/buka akses dokumen, lanjut seleksi, simpan hasil seleksi, aktivasi tahun ajaran, toggle akun admin, reset password, logout |
| Validasi | Validasi HTML5 dan validasi khusus halaman tetap berjalan sebelum konfirmasi; error backend tampil sebagai daftar |

### Berkas baru

- `resources/views/partials/sweetalert.blade.php`
- `resources/views/kepala-sekolah/laporan-cetak.blade.php`
- `resources/views/kepala-sekolah/laporan-pdf.blade.php`
- `public/vendor/sweetalert2/sweetalert2.all.min.js`
- `tests/Feature/KepalaSekolahLaporanTest.php`
- `tests/Feature/SweetAlertNotificationTest.php`

### Berkas yang disesuaikan

- `app/Http/Controllers/KepalaSekolahController.php`
- `routes/web.php`
- `resources/views/kepala-sekolah/laporan.blade.php`
- `resources/views/layouts/app.blade.php`, `resources/views/layouts/dashboard.blade.php`
- `resources/views/calon-murid/pendaftaran.blade.php`, `resources/views/calon-murid/dokumen.blade.php`
- `resources/views/admin/verifikasi/show.blade.php`, `admin/pendaftaran/show.blade.php`, `admin/seleksi/index.blade.php`
- `resources/views/admin/super/akun-admin.blade.php`, `admin/super/tahun-ajaran.blade.php`

### Database

Tidak ada tabel atau kolom baru. Laporan membaca `pendaftarans`, `tahun_ajarans`, `seleksis`, `calon_murids`, dan `dokumen_persyaratans` yang sudah ada.

### Pengujian

`php artisan test --compact` berakhir **94 test lulus, 768 assertion, 0 gagal**, termasuk:

- `KepalaSekolahLaporanTest` - 9 test, 56 assertion,
- `SweetAlertNotificationTest` - 13 test, 58 assertion.

### Catatan

- Tidak ada fitur hapus data pada rute aplikasi. Konfirmasi hapus tetap didukung melalui `data-confirm`, tetapi belum ada tombol hapus yang dapat dipasangi.
- Grafik pada layar memakai batang CSS; halaman cetak dan PDF memakai tabel agar tetap tajam dan ringan.
