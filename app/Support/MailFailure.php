<?php

namespace App\Support;

use Illuminate\Support\Str;
use Throwable;

/**
 * Menerjemahkan kegagalan pengiriman email menjadi kategori, pesan yang
 * dapat dipahami pengguna, dan konteks log yang aman.
 *
 * Kredensial SMTP, App Password, dan alamat email tidak boleh ikut tercatat
 * pada log maupun ditampilkan pada halaman.
 */
class MailFailure
{
    public const AUTENTIKASI = 'autentikasi';

    public const KONEKSI = 'koneksi';

    public const TIMEOUT = 'timeout';

    public const TLS = 'tls';

    public const DITOLAK = 'ditolak';

    public const TIDAK_DIKENAL = 'tidak_dikenal';

    public static function kategori(Throwable $e): string
    {
        $pesan = Str::lower($e->getMessage());

        return match (true) {
            str_contains($pesan, 'authenticate'),
            str_contains($pesan, 'badcredentials'),
            str_contains($pesan, '535'),
            str_contains($pesan, 'invalid credentials') => self::AUTENTIKASI,

            str_contains($pesan, 'maximum execution time'),
            str_contains($pesan, 'timed out'),
            str_contains($pesan, 'timeout') => self::TIMEOUT,

            str_contains($pesan, 'crypto'),
            str_contains($pesan, 'starttls'),
            str_contains($pesan, 'certificate') => self::TLS,

            str_contains($pesan, 'could not be established'),
            str_contains($pesan, 'connection refused'),
            str_contains($pesan, 'getaddrinfo'),
            str_contains($pesan, 'unable to connect'),
            str_contains($pesan, 'no connection could be made') => self::KONEKSI,

            str_contains($pesan, 'rate limit'),
            str_contains($pesan, 'quota'),
            str_contains($pesan, 'daily limit'),
            str_contains($pesan, '550') => self::DITOLAK,

            default => self::TIDAK_DIKENAL,
        };
    }

    /**
     * Pesan untuk pengguna: jelas, tanpa detail teknis dan tanpa kredensial.
     */
    public static function pesanKategori(string $kategori): string
    {
        return match ($kategori) {
            self::AUTENTIKASI => 'Server email menolak autentikasi. Hubungi panitia PSB MIC agar konfigurasi email diperiksa.',
            self::KONEKSI => 'Sistem tidak dapat menghubungi server email. Periksa koneksi internet server lalu coba lagi.',
            self::TIMEOUT => 'Server email tidak merespons tepat waktu. Silakan coba beberapa saat lagi.',
            self::TLS => 'Koneksi aman ke server email gagal. Hubungi panitia PSB MIC untuk memeriksa konfigurasi enkripsi.',
            self::DITOLAK => 'Server email menolak pengiriman karena kuota atau kebijakan penyedia. Silakan coba lagi nanti.',
            default => 'Terjadi gangguan saat mengirim email. Silakan coba beberapa saat lagi.',
        };
    }

    public static function pesanPengguna(Throwable $e): string
    {
        return self::pesanKategori(self::kategori($e));
    }

    /**
     * Konteks log yang aman: tanpa OTP, tanpa kredensial, tanpa alamat email.
     *
     * @return array<string, string|int>
     */
    public static function konteks(Throwable $e, ?int $userId = null): array
    {
        return array_filter([
            'user_id' => $userId,
            'mailer' => (string) config('mail.default'),
            'kategori' => self::kategori($e),
            'exception' => class_basename($e),
            'pesan' => self::sanitasi($e->getMessage()),
        ], static fn ($nilai) => $nilai !== null && $nilai !== '');
    }

    /**
     * Hapus kredensial dan alamat email dari pesan teknis sebelum dicatat.
     */
    public static function sanitasi(string $pesan): string
    {
        $rahasia = [
            (string) config('mail.mailers.smtp.password'),
            (string) config('mail.mailers.smtp.username'),
            (string) config('mail.mailers.gmail-api.client_secret'),
            (string) config('mail.mailers.gmail-api.refresh_token'),
            (string) config('mail.mailers.gmail-api.sender_email'),
            (string) config('mail.from.address'),
        ];

        foreach ($rahasia as $nilai) {
            if ($nilai !== '') {
                $pesan = Str::replace($nilai, '***', $pesan);
            }
        }

        // Sisa alamat email apa pun (misalnya email penerima) tetap disamarkan.
        $pesan = (string) preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '***@***', $pesan);

        return Str::limit($pesan, 500);
    }
}
