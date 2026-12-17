<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetMail;
use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\User;
use App\Support\AdminAlert;
use App\Support\MailFailure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    private const SESSION_EMAIL = 'password_reset_email';

    public function showRequest(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim kode OTP reset kata sandi ke email akun yang terdaftar.
     */
    public function sendOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|string|email',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim((string) $request->email));
        $requestKey = 'password-reset-request:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($requestKey, 5)) {
            $menit = max(1, (int) ceil(RateLimiter::availableIn($requestKey) / 60));

            return back()->withInput($request->only('email'))
                ->with('error', "Terlalu banyak permintaan reset. Silakan coba lagi dalam {$menit} menit.");
        }

        RateLimiter::hit($requestKey, 900);

        $user = User::where('email', $email)->first();

        if (! $user) {
            // Pesan tetap umum agar keberadaan akun tidak mudah ditebak.
            return back()->withInput($request->only('email'))
                ->with('success', 'Jika email tersebut terdaftar, kode OTP reset kata sandi telah dikirim ke kotak masuknya.');
        }

        $sisaCooldown = $this->resendAvailableIn($user);

        if ($sisaCooldown > 0) {
            return back()->withInput($request->only('email'))
                ->with('warning', "Mohon tunggu {$sisaCooldown} detik sebelum meminta kode OTP baru.");
        }

        $resendKey = 'password-reset-send:'.$user->id;
        $batasPerJam = max(1, (int) config('pmb.password_reset.max_resend_per_hour', 5));

        if (RateLimiter::tooManyAttempts($resendKey, $batasPerJam)) {
            $menit = max(1, (int) ceil(RateLimiter::availableIn($resendKey) / 60));

            return back()->withInput($request->only('email'))
                ->with('error', "Batas permintaan OTP tercapai. Silakan coba lagi dalam {$menit} menit.");
        }

        RateLimiter::hit($resendKey, 3600);

        $code = (string) random_int(100000, 999999);
        $expiryMinutes = $this->expiryMinutes();

        // Simpan kondisi sebelumnya agar percobaan yang gagal tidak menghapus
        // kode lama yang mungkin masih berlaku.
        $sebelumnya = [
            'reset_code' => $user->reset_code,
            'reset_code_expires_at' => $user->reset_code_expires_at,
            'reset_sent_at' => $user->reset_sent_at,
            'reset_attempts' => (int) ($user->reset_attempts ?? 0),
        ];

        $user->forceFill([
            'reset_code' => Hash::make($code),
            'reset_code_expires_at' => now()->addMinutes($expiryMinutes),
            'reset_sent_at' => now(),
            'reset_attempts' => 0,
        ])->save();

        $terkirim = true;
        $kategoriGagal = null;

        try {
            Mail::to($user->email)->send(new PasswordResetMail($user, $code, $expiryMinutes));
        } catch (Throwable $e) {
            $terkirim = false;
            $kategoriGagal = MailFailure::kategori($e);

            $user->forceFill($sebelumnya)->save();

            // Kode OTP tidak boleh dicatat di log; kredensial disamarkan.
            Log::error('Gagal mengirim email OTP reset kata sandi PMB MIC.', MailFailure::konteks($e, $user->id));

            AdminAlert::otpGagal($user, 'reset', $kategoriGagal);
        }

        ActivityLog::rekam(
            $terkirim ? 'password_reset.otp_dikirim' : 'password_reset.otp_gagal_dikirim',
            $terkirim
                ? 'Kode OTP reset kata sandi dikirim ke email akun.'
                : 'Pengiriman kode OTP reset kata sandi gagal.',
            $user,
            [],
            array_filter([
                'email' => $user->email,
                'expires_at' => $user->reset_code_expires_at?->toDateTimeString(),
                'mailer' => config('mail.default'),
                'kategori_gagal' => $kategoriGagal,
            ], static fn ($nilai) => $nilai !== null)
        );

        if (! $terkirim) {
            return back()->withInput($request->only('email'))
                ->with('error', 'Kode OTP gagal dikirim. '.MailFailure::pesanKategori($kategoriGagal ?? MailFailure::TIDAK_DIKENAL));
        }

        $request->session()->put(self::SESSION_EMAIL, $user->email);

        return redirect()->route('password.reset')
            ->with('success', 'Kode OTP reset kata sandi telah dikirim ke '.$user->email.'.');
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if (! $email) {
            return redirect()->route('password.request')
                ->with('warning', 'Silakan masukkan email akun Anda terlebih dahulu.');
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $request->session()->forget(self::SESSION_EMAIL);

            return redirect()->route('password.request')
                ->with('error', 'Data akun tidak ditemukan. Silakan ulangi permintaan reset kata sandi.');
        }

        return view('auth.reset-password', [
            'email' => $email,
            'resendTersediaDalam' => $this->resendAvailableIn($user),
            'expiryMinutes' => $this->expiryMinutes(),
        ]);
    }

    /**
     * Verifikasi OTP lalu ganti kata sandi akun.
     */
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => 'required|digits:6',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.digits' => 'Kode OTP harus terdiri dari 6 angka.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = $request->session()->get(self::SESSION_EMAIL);
        $user = $email ? User::where('email', $email)->first() : null;

        if (! $user) {
            return redirect()->route('password.request')
                ->with('error', 'Sesi reset kata sandi tidak ditemukan. Silakan ulangi permintaan reset.');
        }

        $verifyKey = 'password-reset-verify:'.$user->id;

        if (RateLimiter::tooManyAttempts($verifyKey, 10)) {
            $menit = max(1, (int) ceil(RateLimiter::availableIn($verifyKey) / 60));

            return back()->with('error', "Terlalu banyak percobaan verifikasi. Silakan coba lagi dalam {$menit} menit.");
        }

        RateLimiter::hit($verifyKey, 900);

        $batasPercobaan = max(1, (int) config('pmb.password_reset.max_verify_attempts', 5));

        if (! $user->reset_code) {
            return back()->with('error', 'Kode OTP belum tersedia. Silakan minta kode baru.');
        }

        if (! $user->reset_code_expires_at || $user->reset_code_expires_at->isPast()) {
            return back()->with('error', 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru.');
        }

        if ($user->reset_attempts >= $batasPercobaan) {
            return back()->with('error', 'Terlalu banyak percobaan kode OTP yang salah. Silakan minta kode baru.');
        }

        if (! Hash::check($request->code, $user->reset_code)) {
            $user->forceFill(['reset_attempts' => $user->reset_attempts + 1])->save();
            $sisa = max(0, $batasPercobaan - $user->reset_attempts);

            ActivityLog::rekam(
                'password_reset.otp_salah',
                'Percobaan verifikasi OTP reset kata sandi gagal karena kode tidak sesuai.',
                $user,
                [],
                ['sisa_percobaan' => $sisa]
            );

            return back()->with('error', "Kode OTP tidak sesuai. Sisa percobaan: {$sisa} kali.");
        }

        $user->forceFill([
            'password' => Hash::make((string) $request->password),
            'reset_code' => null,
            'reset_code_expires_at' => null,
            'reset_sent_at' => null,
            'reset_attempts' => 0,
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'remember_token' => null,
        ])->save();

        RateLimiter::clear($verifyKey);

        ActivityLog::rekam(
            'password.direset',
            'Kata sandi akun berhasil direset melalui verifikasi OTP email.',
            $user,
            [],
            ['email' => $user->email]
        );

        Notification::send(
            $user->id,
            'Kata Sandi Berhasil Diubah',
            'Kata sandi akun PSB MIC Anda baru saja direset. Jika bukan Anda yang melakukannya, segera hubungi panitia PSB MIC.'
        );

        if (Auth::check()) {
            Auth::logout();
        }

        $request->session()->forget(self::SESSION_EMAIL);

        return redirect()->route('login')
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }

    private function expiryMinutes(): int
    {
        return max(1, (int) config('pmb.password_reset.expiry_minutes', 15));
    }

    private function resendAvailableIn(User $user): int
    {
        if (! $user->reset_sent_at) {
            return 0;
        }

        $nextAllowed = $user->reset_sent_at->copy()->addSeconds(
            max(1, (int) config('pmb.password_reset.resend_cooldown_seconds', 60))
        );

        if ($nextAllowed->isFuture()) {
            return max(1, (int) ceil(now()->diffInSeconds($nextAllowed)));
        }

        return 0;
    }
}
