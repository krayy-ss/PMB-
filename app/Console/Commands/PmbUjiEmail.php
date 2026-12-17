<?php

namespace App\Console\Commands;

use App\Support\MailFailure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PmbUjiEmail extends Command
{
    protected $signature = 'pmb:uji-email
        {tujuan : Alamat email tujuan pengujian}
        {--otp : Kirim contoh email berisi kode OTP seperti email verifikasi}';

    protected $description = 'Uji konfigurasi pengiriman email PMB MIC (SMTP/Gmail API) dan tampilkan penyebab kegagalan';

    public function handle(): int
    {
        $tujuan = (string) $this->argument('tujuan');

        if (! filter_var($tujuan, FILTER_VALIDATE_EMAIL)) {
            $this->error('Alamat tujuan tidak valid: '.$tujuan);

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');

        $this->line('Konfigurasi email saat ini:');
        $this->table(['Pengaturan', 'Nilai'], $this->barisKonfigurasi($mailer));

        $this->line('Antrean dan status:');
        $this->table(['Pengaturan', 'Nilai'], $this->barisAntrean());

        $subjek = 'Uji Email PMB MIC '.now()->format('d-m-Y H:i:s');

        try {
            if ($this->option('otp')) {
                $kode = (string) random_int(100000, 999999);

                Mail::raw(
                    "Ini email uji pengiriman OTP PMB MIC.\n\n".
                    "Kode contoh: {$kode}\n\n".
                    'Kode ini hanya untuk pengujian konfigurasi dan tidak berlaku di aplikasi.',
                    function ($message) use ($tujuan, $subjek) {
                        $message->to($tujuan)->subject($subjek);
                    }
                );

                unset($kode);
            } else {
                Mail::raw(
                    'Email uji dari aplikasi PMB MIC. Jika Anda menerima pesan ini, konfigurasi pengiriman email sudah benar.',
                    function ($message) use ($tujuan, $subjek) {
                        $message->to($tujuan)->subject($subjek);
                    }
                );
            }
        } catch (Throwable $e) {
            $kategori = MailFailure::kategori($e);

            $this->newLine();
            $this->error('PENGIRIMAN GAGAL');
            $this->line('Kategori: '.$kategori);
            $this->line('Jenis: '.class_basename($e));
            $this->line('Pesan: '.MailFailure::sanitasi($e->getMessage()));
            $this->newLine();
            $this->line('Dampak ke pengguna: '.MailFailure::pesanKategori($kategori));
            $this->newLine();
            $this->tampilkanSaran($mailer, $kategori);

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Email diterima oleh penyedia email tanpa error.');
        $this->line('Tujuan: '.$tujuan);
        $this->line('Periksa kotak masuk (dan folder spam) alamat tersebut untuk memastikan email benar-benar sampai.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{0:string,1:string}>
     */
    private function barisKonfigurasi(string $mailer): array
    {
        $baris = [
            ['MAIL_MAILER', $mailer],
            ['MAIL_FROM_ADDRESS', (string) config('mail.from.address')],
        ];

        if ($mailer === 'gmail-api') {
            $baris[] = ['GMAIL_API_CLIENT_ID', config('mail.mailers.gmail-api.client_id') ? '(terisi)' : '(kosong)'];
            $baris[] = ['GMAIL_API_CLIENT_SECRET', config('mail.mailers.gmail-api.client_secret') ? '(terisi)' : '(kosong)'];
            $baris[] = ['GMAIL_API_REFRESH_TOKEN', config('mail.mailers.gmail-api.refresh_token') ? '(terisi)' : '(kosong)'];
            $baris[] = ['GMAIL_API_SENDER_EMAIL', (string) config('mail.mailers.gmail-api.sender_email')];
            $baris[] = ['GMAIL_API_REDIRECT_URI', (string) config('mail.mailers.gmail-api.redirect_uri')];

            return $baris;
        }

        $baris[] = ['MAIL_HOST', (string) config('mail.mailers.smtp.host')];
        $baris[] = ['MAIL_PORT', (string) config('mail.mailers.smtp.port')];
        $baris[] = ['MAIL_SCHEME', (string) (config('mail.mailers.smtp.scheme') ?: '(tanpa enkripsi)')];
        $baris[] = ['MAIL_USERNAME', config('mail.mailers.smtp.username') ? '(terisi)' : '(kosong)'];
        $baris[] = ['MAIL_PASSWORD', config('mail.mailers.smtp.password') ? '(terisi)' : '(kosong)'];

        return $baris;
    }

    /**
     * Email OTP dikirim langsung (sinkron) agar aplikasi mengetahui hasilnya.
     * Antrean tetap dilaporkan untuk memastikan konfigurasi tidak salah.
     *
     * @return array<int, array{0:string,1:string}>
     */
    private function barisAntrean(): array
    {
        $baris = [
            ['QUEUE_CONNECTION', (string) config('queue.default')],
            ['Email lewat antrean', 'Tidak (dikirim langsung agar status berhasil/gagal akurat)'],
        ];

        try {
            if (Schema::hasTable('jobs')) {
                $baris[] = ['jobs menunggu', (string) DB::table('jobs')->count()];
            } else {
                $baris[] = ['Tabel jobs', 'TIDAK ADA (jalankan php artisan migrate)'];
            }

            if (Schema::hasTable('failed_jobs')) {
                $baris[] = ['failed_jobs', (string) DB::table('failed_jobs')->count()];
            } else {
                $baris[] = ['Tabel failed_jobs', 'TIDAK ADA (jalankan php artisan migrate)'];
            }
        } catch (Throwable $e) {
            $baris[] = ['Tabel antrean', 'Tidak dapat dibaca: '.class_basename($e)];
        }

        return $baris;
    }

    private function tampilkanSaran(string $mailer, string $kategori): void
    {
        $this->warn('Periksa:');

        if ($mailer === 'gmail-api') {
            $this->line('1. Pastikan Gmail API sudah diaktifkan di Google Cloud Console.');
            $this->line('2. Jalankan php artisan gmail:oauth untuk membuat refresh token yang valid.');
            $this->line('3. Pastikan scope gmail.send disetujui dan refresh token belum dicabut.');
            $this->line('4. Pastikan GMAIL_API_SENDER_EMAIL sama dengan akun Gmail yang diautentikasi.');
            $this->line('5. Pastikan GMAIL_API_CLIENT_ID dan GMAIL_API_CLIENT_SECRET benar.');

            return;
        }

        if ($kategori === MailFailure::AUTENTIKASI) {
            $this->line('Khusus autentikasi Gmail:');
            $this->line('1. Gmail menolak username + App Password. Buat App Password baru di https://myaccount.google.com/apppasswords');
            $this->line('2. Pastikan App Password dibuat dari akun Gmail yang sama dengan MAIL_USERNAME.');
            $this->line('3. Pastikan verifikasi 2 langkah aktif dan App Password lama sudah dihapus.');
            $this->line('4. Isi MAIL_PASSWORD tanpa spasi, lalu jalankan php artisan config:clear.');
            $this->newLine();
            $this->line('Konfigurasi SMTP umum:');
        }

        $this->line('1. Pastikan MAIL_HOST dan MAIL_PORT sesuai penyedia SMTP.');
        $this->line('2. Untuk port 587 gunakan MAIL_SCHEME=smtp atau null (STARTTLS otomatis), port 465 gunakan MAIL_SCHEME=smtps.');
        $this->line('3. Pastikan MAIL_USERNAME dan MAIL_PASSWORD benar (Gmail memerlukan App Password, bukan password akun).');
        $this->line('4. Pastikan MAIL_FROM_ADDRESS diizinkan oleh penyedia SMTP.');
        $this->line('5. Bila memakai server lokal, pastikan server SMTP benar-benar berjalan.');
    }
}
