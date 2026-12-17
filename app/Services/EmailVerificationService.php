<?php

namespace App\Services;

use App\Mail\EmailVerificationMail;
use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\User;
use App\Support\AdminAlert;
use App\Support\MailFailure;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

class EmailVerificationService
{
    /**
     * Kategori kegagalan pengiriman terakhir (null bila berhasil).
     */
    private ?string $lastFailure = null;

    public function expiryMinutes(): int
    {
        return max(1, (int) config('pmb.otp.expiry_minutes', 15));
    }

    public function resendCooldownSeconds(): int
    {
        return max(1, (int) config('pmb.otp.resend_cooldown_seconds', 60));
    }

    public function maxVerifyAttempts(): int
    {
        return max(1, (int) config('pmb.otp.max_verify_attempts', 5));
    }

    public function maxResendPerHour(): int
    {
        return max(1, (int) config('pmb.otp.max_resend_per_hour', 5));
    }

    /**
     * Sisa detik sebelum kode OTP boleh dikirim ulang.
     */
    public function resendAvailableIn(User $user): int
    {
        if (! $user->verification_sent_at) {
            return 0;
        }

        $nextAllowed = $user->verification_sent_at->copy()->addSeconds($this->resendCooldownSeconds());

        if ($nextAllowed->isFuture()) {
            return max(1, (int) ceil(now()->diffInSeconds($nextAllowed)));
        }

        return 0;
    }

    /**
     * Buat OTP baru, simpan dalam bentuk hash, lalu kirim email secara
     * sinkron ke alamat email akun yang terdaftar.
     *
     * Kode asli tidak pernah disimpan di database, session, atau log.
     *
     * @return bool true jika email berhasil dikirim.
     */
    public function sendCode(User $user): bool
    {
        $this->lastFailure = null;

        // Simpan kondisi OTP sebelumnya agar percobaan yang gagal tidak
        // menghapus kode lama yang mungkin masih berlaku.
        $sebelumnya = [
            'verification_code' => $user->verification_code,
            'verification_code_expires_at' => $user->verification_code_expires_at,
            'verification_sent_at' => $user->verification_sent_at,
            'verification_attempts' => (int) ($user->verification_attempts ?? 0),
        ];

        $code = (string) random_int(100000, 999999);
        $kedaluwarsa = now()->addMinutes($this->expiryMinutes());

        $user->forceFill([
            'verification_code' => Hash::make($code),
            'verification_code_expires_at' => $kedaluwarsa,
            'verification_sent_at' => now(),
            'verification_attempts' => 0,
        ])->save();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addHours(24),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ]
        );

        $terkirim = true;

        try {
            Mail::to($user->email)->send(
                new EmailVerificationMail($user, $code, $verificationUrl, $this->expiryMinutes())
            );
        } catch (Throwable $e) {
            $terkirim = false;
            $this->lastFailure = MailFailure::kategori($e);

            // Kode lama dipulihkan dan data pengiriman yang gagal dibersihkan,
            // sehingga pengguna dapat mencoba lagi tanpa menunggu cooldown.
            // Batas pengiriman per jam tetap berlaku di controller.
            $user->forceFill($sebelumnya)->save();

            // Detail teknis hanya masuk log dengan kredensial tersamarkan.
            // Kode OTP tidak pernah dicatat.
            Log::error('Gagal mengirim email verifikasi PMB MIC.', MailFailure::konteks($e, $user->id));

            AdminAlert::otpGagal($user, 'verifikasi', $this->lastFailure);
        }

        ActivityLog::rekam(
            $terkirim ? 'otp.dikirim' : 'otp.gagal_dikirim',
            $terkirim
                ? 'Kode OTP verifikasi email dikirim ke alamat email akun.'
                : 'Pengiriman kode OTP verifikasi email gagal.',
            $user,
            [],
            array_filter([
                'email' => $user->email,
                'expires_at' => $user->verification_code_expires_at?->toDateTimeString(),
                'mailer' => config('mail.default'),
                'kategori_gagal' => $this->lastFailure,
            ], static fn ($nilai) => $nilai !== null)
        );

        return $terkirim;
    }

    /**
     * Pesan aman untuk ditampilkan ketika pengiriman OTP gagal.
     */
    public function lastFailureMessage(): string
    {
        return MailFailure::pesanKategori($this->lastFailure ?? MailFailure::TIDAK_DIKENAL);
    }

    /**
     * Tandai email terverifikasi dan bersihkan data OTP (single-use).
     */
    public function markVerified(User $user): User
    {
        if (! $user->hasVerifiedEmail()) {
            $user->forceFill([
                'email_verified_at' => now(),
                'verification_code' => null,
                'verification_code_expires_at' => null,
                'verification_sent_at' => null,
                'verification_attempts' => 0,
            ])->save();

            ActivityLog::rekam(
                'email.terverifikasi',
                'Email akun berhasil diverifikasi melalui kode OTP/tautan verifikasi.',
                $user,
                ['email_verified_at' => null],
                ['email_verified_at' => $user->email_verified_at?->toDateTimeString()]
            );

            Notification::send(
                $user->id,
                'Email Berhasil Diverifikasi',
                'Email akun PMB MIC Anda telah terverifikasi. Silakan lengkapi pendaftaran Anda.',
                '/calon-murid/dashboard'
            );
        }

        return $user->refresh();
    }
}
