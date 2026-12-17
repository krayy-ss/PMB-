# Panduan Email & OTP PMB MIC

Dokumen ini menjelaskan cara kerja pengiriman email OTP di sistem PMB MIC,
konfigurasi yang dipakai, cara menguji, dan langkah penanganan bila email gagal
dikirim.

## 1. Ringkasan Alur OTP

| Kebutuhan | Titik kirim | Penerima |
|---|---|---|
| Verifikasi pendaftaran | `AuthController::register()` → `EmailVerificationService::sendCode()` | Email yang didaftarkan calon murid |
| Kirim ulang OTP verifikasi | `AuthController::resendVerificationCode()` | Email akun yang sedang diverifikasi |
| Reset kata sandi | `PasswordResetController::sendOtp()` | Email akun yang terdaftar |

Email dikirim menggunakan **Mailable** Laravel:

- `App\Mail\EmailVerificationMail`
- `App\Mail\PasswordResetMail`

Keduanya memakai mailer default dari `config/mail.php` yang membaca nilai `.env`.

## 2. Konfigurasi `.env`

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=smtp
MAIL_USERNAME=keamanansiberdirektoratkepatuh@gmail.com
MAIL_PASSWORD=AppPasswordTanpaSpasi
MAIL_TIMEOUT=15
MAIL_FROM_ADDRESS=keamanansiberdirektoratkepatuh@gmail.com
MAIL_FROM_NAME="PMB MIC"
```

Catatan:

- Port 587 memakai STARTTLS. `MAIL_SCHEME=smtp` atau `MAIL_SCHEME=null` sama-sama benar.
- Port 465 memakai SSL, gunakan `MAIL_SCHEME=smtps`.
- Gmail **wajib** memakai App Password 16 karakter, bukan password akun.
- Setelah mengubah `.env`, jalankan `php artisan config:clear`.

## 3. Antrean (Queue)

Saat ini **email OTP tidak melewati antrean**. Pengiriman dilakukan langsung
(sinkron) melalui `Mail::to(...)->send(...)`.

Alasannya: aplikasi harus tahu pasti apakah email benar-benar dikirim, sehingga
tidak menampilkan pesan "OTP berhasil dikirim" padahal gagal. Bila email
diantrekan, status di halaman hanya berarti "masuk antrean".

Konfigurasi antrean saat ini:

```env
QUEUE_CONNECTION=database
```

Tabel antrean yang tersedia: `jobs`, `job_batches`, `failed_jobs`.

### Jika nanti email ingin diantrekan

1. Tambahkan `implements ShouldQueue` pada Mailable.
2. Pastikan tabel antrean sudah dimigrasi: `php artisan migrate`.
3. Jalankan worker:

   ```sh
   php artisan queue:work --tries=3 --timeout=60
   ```

4. Untuk produksi, jalankan worker secara permanen (Supervisor / Task Scheduler
   di Windows), bukan dari terminal yang bisa ditutup.
5. Periksa kegagalan:

   ```sh
   php artisan queue:failed
   php artisan queue:retry all
   ```

6. Ubah teks di halaman menjadi "kode OTP sedang diproses", bukan "telah dikirim".

Selama email masih sinkron, worker tidak diperlukan untuk OTP.

## 4. Menguji Pengiriman

```sh
php artisan pmb:uji-email alamat@tujuan.com
php artisan pmb:uji-email alamat@tujuan.com --otp
```

Perintah menampilkan:

- konfigurasi mailer (kredensial hanya ditampilkan sebagai `(terisi)`),
- status antrean (`jobs`, `failed_jobs`),
- kategori kegagalan bila pengiriman gagal, misalnya `autentikasi`, `koneksi`,
  `timeout`, `tls`, atau `ditolak`,
- pesan teknis yang sudah disamarkan (tanpa App Password dan alamat email).

Jika berhasil, periksa kotak masuk **dan folder spam**.

## 5. Perilaku Saat Gagal

- Pendaftaran tetap berhasil, tetapi pengguna melihat peringatan bahwa email
  verifikasi gagal dikirim beserta sebab yang aman untuk ditampilkan.
- Kode OTP yang gagal dikirim **tidak** disimpan sebagai kode aktif; kondisi OTP
  sebelumnya dipulihkan sehingga kode lama yang masih berlaku tidak ikut hilang.
- Halaman verifikasi hanya menampilkan "kode telah dikirim" bila benar-benar ada
  kode aktif yang tersimpan dari pengiriman yang berhasil.
- Kegagalan dicatat ke `activity_logs` dengan aksi `otp.gagal_dikirim` atau
  `password_reset.otp_gagal_dikirim`.
- Detail teknis dicatat ke `storage/logs/laravel.log` dengan kredensial dan
  alamat email disamarkan.

## 6. Keamanan OTP

| Aturan | Nilai |
|---|---|
| Panjang kode | 6 angka |
| Penyimpanan | Hash (`Hash::make`), bukan teks biasa |
| Masa berlaku | 15 menit (`PMB_OTP_EXPIRY_MINUTES`, `PMB_RESET_EXPIRY_MINUTES`) |
| Sekali pakai | Kode dihapus setelah verifikasi berhasil |
| Batas percobaan salah | 5 kali (`PMB_*_MAX_VERIFY_ATTEMPTS`) |
| Cooldown kirim ulang | 60 detik (`PMB_*_RESEND_COOLDOWN_SECONDS`) |
| Batas kirim per jam | 5 kali (`PMB_*_MAX_RESEND_PER_HOUR`) |
| Pencatatan | Kode OTP tidak pernah masuk log, session, atau respons frontend |

## 7. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| `535 5.7.8 Username and Password not accepted` | App Password salah, sudah dicabut, atau dibuat di akun lain | Buat App Password baru dari akun yang sama dengan `MAIL_USERNAME`, isi tanpa spasi, lalu `php artisan config:clear` |
| `Connection could not be established` | Host/port salah atau internet server terblokir | Periksa `MAIL_HOST`, `MAIL_PORT`, dan firewall |
| `Maximum execution time ... exceeded` | Server email tidak merespons | Naikkan `MAIL_TIMEOUT`, periksa koneksi |
| Email tidak masuk padahal tidak ada error | Masuk folder spam atau alamat salah | Periksa spam, pastikan email penerima benar |
| `550` / kuota | Batas pengiriman penyedia | Tunggu atau gunakan penyedia/domain resmi |
| Menu App Password tidak tersedia | 2-Step Verification mati atau akun Workspace dibatasi | Aktifkan 2FA atau hubungi admin Google Workspace |

## 8. Pemantauan dari Sisi Admin

Admin PSB MIC mendapat dua halaman baru:

| Halaman | Rute | Isi |
|---|---|---|
| Pemantauan Email | `/admin/email` | Ringkasan total/berhasil/gagal/gagal 24 jam, riwayat pengiriman OTP verifikasi dan reset kata sandi, filter status/jenis/pencarian |
| Log Aktivitas | `/admin/aktivitas` | Seluruh `activity_logs` dengan filter aksi, pengguna, dan pencarian |

Selain itu, admin aktif menerima **notifikasi in-app** ketika:

- pengiriman OTP verifikasi email gagal,
- pengiriman OTP reset kata sandi gagal,
- ada akun calon santri baru dibuat.

Notifikasi kegagalan memuat alamat email akun terdampak dan kategori kegagalan
(misalnya `autentikasi` atau `koneksi`), tetapi **tidak pernah** memuat kode OTP,
kata sandi, atau kredensial SMTP. Kode OTP tetap tidak dapat dilihat dari halaman
mana pun karena hanya disimpan sebagai hash.

Kedua halaman hanya dapat diakses akun dengan role `admin`. Calon murid yang
mencoba membukanya akan dialihkan ke dashboard-nya.

## 9. Catatan Gmail

Gmail biasa membatasi pengiriman (sekitar 500 email/hari per akun). Untuk
produksi jangka panjang, gunakan domain resmi sekolah atau Gmail API (OAuth2).
Panduan Gmail API tersedia di `docs/PANDUAN_GMAIL_API.md`.
