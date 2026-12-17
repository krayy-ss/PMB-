# Panduan Integrasi Gmail API (OAuth2)

Sistem PSB MIC memakai Gmail API untuk mengirim kode OTP verifikasi pendaftaran
dan OTP reset kata sandi. Berbeda dengan SMTP, Gmail API memerlukan **OAuth2**
(Client ID, Client Secret, dan Refresh Token), bukan App Password.

Akun pengirim yang dipakai:

```
keamanansiberdirektoratkepatuh@gmail.com
```

## 1. Siapkan Google Cloud Console

1. Buka <https://console.cloud.google.com/> lalu login dengan akun Gmail pengirim.
2. Buat project baru (misalnya `PSB MIC`) atau pilih project yang sudah ada.
3. Masuk ke **APIs & Services > Library**, cari **Gmail API**, lalu klik **Enable**.
4. Masuk ke **APIs & Services > OAuth consent screen**:
   - Pilih **External**.
   - Isi nama aplikasi: `PSB MIC`.
   - Isi email dukungan: `keamanansiberdirektoratkepatuh@gmail.com`.
   - Tambahkan scope `https://www.googleapis.com/auth/gmail.send`.
   - Pada bagian **Test users**, tambahkan `keamanansiberdirektoratkepatuh@gmail.com`.
5. Masuk ke **APIs & Services > Credentials > Create Credentials > OAuth client ID**.
6. Pilih **Web application**.
7. Pada **Authorized redirect URIs**, tambahkan persis:

```
http://localhost:8000/oauth/gmail/callback
```

Jika `APP_URL` berbeda, sesuaikan dengan nilai
`GMAIL_API_REDIRECT_URI` di `.env`.

8. Salin **Client ID** dan **Client Secret**.

## 2. Isi Kredensial Dasar di `.env`

```env
GMAIL_API_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GMAIL_API_CLIENT_SECRET=xxxxxxxxxxxxxxxx
GMAIL_API_SENDER_EMAIL=keamanansiberdirektoratkepatuh@gmail.com
GMAIL_API_REDIRECT_URI="${APP_URL}/oauth/gmail/callback"
GMAIL_API_SCOPE=https://www.googleapis.com/auth/gmail.send
```

Refresh token belum diisi pada tahap ini.

## 3. Buat Refresh Token

Jalankan:

```sh
php artisan gmail:oauth
```

Perintah akan menampilkan URL otorisasi Google.

1. Buka URL tersebut di browser.
2. Login dengan `keamanansiberdirektoratkepatuh@gmail.com`.
3. Setujui akses **Send email on your behalf**.
4. Browser akan diarahkan ke `http://localhost:8000/oauth/gmail/callback?code=...`.
   Halaman boleh menampilkan 404; yang penting **salin seluruh URL dari address bar**.
5. Jalankan:

```sh
php artisan gmail:oauth --code="PASTE_URL_CALLBACK_LENGKAP"
```

Perintah akan:
- menukar kode menjadi refresh token,
- menguji koneksi ke Gmail API,
- menyimpan `GMAIL_API_REFRESH_TOKEN` ke `.env`.

Jika ingin sekaligus mengaktifkan Gmail API:

```sh
php artisan gmail:oauth --code="PASTE_URL_CALLBACK_LENGKAP" --activate
```

`--activate` mengubah `MAIL_MAILER=gmail-api` di `.env`.

## 4. Uji Pengiriman

```sh
php artisan pmb:uji-email keamanansiberdirektoratkepatuh@gmail.com --otp
```

Jika berhasil, email uji akan masuk ke kotak masuk. Periksa juga folder spam.

## 5. Alur OTP di Aplikasi

| Kebutuhan | Alur |
|---|---|
| Verifikasi pendaftaran | Kode OTP dikirim ke email calon santri saat registrasi dan dapat dikirim ulang. |
| Reset kata sandi | Pengguna membuka **Lupa Password?**, memasukkan email akun, lalu kode OTP dikirim ke email terdaftar. |

Ketentuan keamanan:

- Kode OTP disimpan sebagai hash, bukan teks biasa.
- Kode berlaku 15 menit dan hanya dapat dipakai sekali.
- Ada batas percobaan salah dan cooldown kirim ulang.
- Kode OTP tidak pernah dicatat di log.
- Setelah reset berhasil, akun harus login ulang.

## 6. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| `GMAIL_API_CLIENT_ID ... belum diisi` | Kredensial belum lengkap | Isi Client ID/Secret di `.env`, lalu `php artisan config:clear`. |
| `invalid_grant` | Refresh token dicabut/kedaluwarsa | Cabut akses di <https://myaccount.google.com/permissions>, lalu ulangi `gmail:oauth`. |
| `accessNotConfigured` | Gmail API belum diaktifkan | Aktifkan Gmail API di Google Cloud Console. |
| `insufficientPermissions` | Scope `gmail.send` belum disetujui | Ulangi consent dengan scope yang benar. |
| `From address not allowed` | Email pengirim berbeda dengan akun OAuth | Samakan `GMAIL_API_SENDER_EMAIL` dengan akun yang diautentikasi. |
| Email masuk spam | Reputasi pengirim Gmail biasa | Tandai bukan spam; untuk produksi gunakan domain resmi sekolah. |

## 7. Catatan Produksi

- Jangan commit file `.env`.
- Batasi akses Google Cloud Console hanya untuk admin keamanan.
- Jika refresh token bocor, segera cabut akses di akun Google dan buat token baru.
- Untuk volume besar, pertimbangkan Google Workspace dengan domain resmi sekolah.
