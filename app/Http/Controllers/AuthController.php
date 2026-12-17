<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CalonMurid;
use App\Models\Notification;
use App\Models\OrangTuaWali;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Services\EmailVerificationService;
use App\Support\AdminAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private EmailVerificationService $emailVerification) {}

    public function showLogin()
    {
        if (Auth::check()) {
            if (Auth::user()->role === 'calon_murid' && ! Auth::user()->hasVerifiedEmail()) {
                session(['verification_email' => Auth::user()->email]);

                return redirect()->route('verification.notice');
            }

            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ], [
            'email.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Cek login via email atau no telepon
        $loginField = filter_var($request->email, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $user = User::where($loginField, $request->email)->first();

        // Akun nonaktif tidak boleh login
        if ($user && ! $user->isActive()) {
            return back()->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Super Admin PSB MIC.']);
        }

        // Akun yang terkunci sementara karena terlalu banyak percobaan login
        if ($user && $user->isLocked()) {
            $sisaDetik = (int) now()->diffInSeconds($user->locked_until);
            $sisaMenit = max(1, (int) ceil($sisaDetik / 60));

            return back()->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => "Akun terkunci sementara karena terlalu banyak percobaan login. Coba lagi dalam {$sisaMenit} menit."]);
        }

        // Pembatasan percobaan login berbasis email + IP.
        // Super Admin memiliki batas lebih ketat (3 percobaan).
        $throttleKey = Str::lower($request->email).'|'.$request->ip();
        $maxAttempts = $user && $user->isSuperAdmin() ? 3 : 5;

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $detik = RateLimiter::availableIn($throttleKey);
            $menit = max(1, (int) ceil($detik / 60));

            return back()->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$menit} menit."]);
        }

        if (Auth::attempt([$loginField => $request->email, 'password' => $request->password], $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            // Calon murid wajib memverifikasi email sebelum menggunakan sistem
            if ($user->role === 'calon_murid' && ! $user->hasVerifiedEmail()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                session(['verification_email' => $user->email]);

                return redirect()->route('verification.notice')
                    ->with('warning', 'Email Anda belum terverifikasi. Silakan masukkan kode OTP yang telah dikirim ke email Anda.');
            }

            RateLimiter::clear($throttleKey);
            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();

            return $this->redirectBasedOnRole($user)
                ->with('success', 'Selamat datang kembali, '.$user->name.'!');
        }

        // Catat percobaan login gagal
        RateLimiter::hit($throttleKey, 900);

        if ($user) {
            $attempts = $user->failed_login_attempts + 1;
            $threshold = $user->isSuperAdmin() ? 3 : 5;
            $lockMinutes = $user->isSuperAdmin() ? 30 : 15;

            $user->forceFill(['failed_login_attempts' => $attempts])->save();

            if ($attempts >= $threshold) {
                $user->forceFill(['locked_until' => now()->addMinutes($lockMinutes)])->save();

                return back()->withInput($request->only('email', 'remember'))
                    ->withErrors(['email' => "Akun terkunci selama {$lockMinutes} menit karena {$attempts} kali percobaan login gagal."]);
            }
        }

        return back()->withInput($request->only('email', 'remember'))
            ->withErrors(['email' => 'Kombinasi email/telepon dan password tidak sesuai.']);
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.register');
    }

    /**
     * Registrasi akun calon murid cukup menggunakan nama, email, dan password.
     * Nomor WhatsApp tidak lagi menjadi syarat pembuatan akun; nomor HP tetap
     * dikumpulkan pada formulir Data Diri dan Data Orang Tua/Wali.
     */
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar dalam sistem.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => null,
                'password' => Hash::make($request->password),
                'role' => 'calon_murid',
                'is_active' => true,
            ]);

            // Buat data profil calon murid awal
            $calonMurid = CalonMurid::create([
                'user_id' => $user->id,
                'nama_lengkap' => $request->name,
            ]);

            // Buat data orang tua wali awal
            OrangTuaWali::create([
                'calon_murid_id' => $calonMurid->id,
            ]);

            // Buat draft pendaftaran awal
            Pendaftaran::create([
                'calon_murid_id' => $calonMurid->id,
                'status_pendaftaran' => 'Draft',
                'status_kelengkapan' => 'Belum Lengkap',
            ]);

            return $user;
        });

        Notification::send(
            $user->id,
            'Akun PMB Berhasil Dibuat',
            'Selamat datang di PMB MIC! Verifikasi email Anda terlebih dahulu, lalu lengkapi Data Diri, Data Orang Tua/Wali, pilih Jalur Pendidikan, dan unggah dokumen persyaratan.',
            '/calon-murid/dashboard'
        );

        // Panitia PSB mendapat pemberitahuan agar dapat memantau pendaftar baru.
        AdminAlert::pendaftarBaru($user);

        $terkirim = $this->emailVerification->sendCode($user);
        session(['verification_email' => $user->email]);

        $response = redirect()->route('verification.notice');

        if ($terkirim) {
            return $response->with('success', 'Registrasi berhasil! Kode OTP verifikasi telah dikirim ke email '.$user->email.'.');
        }

        return $response->with('warning', 'Akun berhasil dibuat, tetapi email verifikasi gagal dikirim. '
            .$this->emailVerification->lastFailureMessage()
            .' Gunakan tombol "Kirim Ulang Kode OTP" setelah masalah teratasi.');
    }

    public function showVerificationNotice(Request $request)
    {
        if (Auth::check() && Auth::user()->hasVerifiedEmail()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        $email = $request->session()->get('verification_email') ?? Auth::user()?->email;

        if (! $email) {
            return redirect()->route('login')
                ->with('warning', 'Silakan login terlebih dahulu untuk memverifikasi email.');
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $request->session()->forget('verification_email');

            return redirect()->route('login')
                ->with('error', 'Data akun tidak ditemukan. Silakan login atau daftar kembali.');
        }

        if ($user->hasVerifiedEmail()) {
            $request->session()->forget('verification_email');

            return redirect()->route('login')
                ->with('success', 'Email Anda sudah terverifikasi. Silakan login.');
        }

        $expiryMinutes = $this->emailVerification->expiryMinutes();
        $resendCooldownSeconds = $this->emailVerification->resendCooldownSeconds();
        $resendTersediaDalam = $this->emailVerification->resendAvailableIn($user);

        // Hanya tampilkan "kode telah dikirim" bila benar-benar ada kode aktif
        // yang tersimpan setelah pengiriman berhasil.
        $kodeAktif = $user->verification_code !== null
            && $user->verification_code_expires_at !== null
            && $user->verification_code_expires_at->isFuture();

        return view('auth.verify-email', compact(
            'user',
            'email',
            'expiryMinutes',
            'resendCooldownSeconds',
            'resendTersediaDalam',
            'kodeAktif'
        ));
    }

    public function verifyCode(Request $request)
    {
        $request->validate([
            'code' => 'required|digits:6',
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.digits' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

        $email = $request->session()->get('verification_email');
        $user = $email ? User::where('email', $email)->first() : null;

        if (! $user) {
            return redirect()->route('verification.notice')
                ->with('error', 'Sesi verifikasi tidak ditemukan. Silakan kirim ulang kode OTP.');
        }

        if ($user->hasVerifiedEmail()) {
            $request->session()->forget('verification_email');

            return redirect()->route('login')->with('success', 'Email Anda sudah terverifikasi. Silakan login.');
        }

        $batasPercobaan = $this->emailVerification->maxVerifyAttempts();

        if (! $user->verification_code) {
            return back()->with('error', 'Kode OTP belum tersedia. Silakan klik "Kirim Ulang Kode OTP".');
        }

        if (! $user->verification_code_expires_at || $user->verification_code_expires_at->isPast()) {
            return back()->with('error', 'Kode OTP sudah kedaluwarsa. Silakan klik "Kirim Ulang Kode OTP" untuk mendapatkan kode baru.');
        }

        if ($user->verification_attempts >= $batasPercobaan) {
            return back()->with('error', 'Terlalu banyak percobaan kode OTP yang salah. Silakan kirim ulang kode OTP baru.');
        }

        if (! Hash::check($request->code, $user->verification_code)) {
            $user->forceFill(['verification_attempts' => $user->verification_attempts + 1])->save();
            $sisa = max(0, $batasPercobaan - $user->verification_attempts);

            ActivityLog::rekam(
                'otp.verifikasi_gagal',
                'Percobaan verifikasi email gagal karena kode OTP tidak sesuai.',
                $user,
                [],
                ['sisa_percobaan' => $sisa]
            );

            return back()->with('error', "Kode OTP tidak sesuai. Sisa percobaan: {$sisa} kali.");
        }

        $user = $this->emailVerification->markVerified($user);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('verification_email');

        return $this->redirectBasedOnRole($user)
            ->with('success', 'Email berhasil diverifikasi. Akun Anda kini aktif dan email telah dikunci.');
    }

    public function verifyLink(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->email), $hash)) {
            abort(403, 'Tautan verifikasi tidak valid.');
        }

        if (! $user->isActive()) {
            return redirect()->route('login')
                ->with('error', 'Akun Anda sedang dinonaktifkan. Silakan hubungi Super Admin PSB MIC.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('login')
                ->with('success', 'Email Anda sudah terverifikasi. Silakan login.');
        }

        $user = $this->emailVerification->markVerified($user);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('verification_email');

        return $this->redirectBasedOnRole($user)
            ->with('success', 'Email berhasil diverifikasi. Akun Anda kini aktif dan email telah dikunci.');
    }

    public function resendVerificationCode(Request $request)
    {
        $email = $request->session()->get('verification_email') ?? Auth::user()?->email;
        $user = $email ? User::where('email', $email)->first() : null;

        if (! $user) {
            return redirect()->route('verification.notice')
                ->with('error', 'Sesi verifikasi tidak ditemukan. Silakan login terlebih dahulu.');
        }

        if ($user->hasVerifiedEmail()) {
            $request->session()->forget('verification_email');

            return redirect()->route('login')->with('success', 'Email Anda sudah terverifikasi. Silakan login.');
        }

        $sisaCooldown = $this->emailVerification->resendAvailableIn($user);

        if ($sisaCooldown > 0) {
            return back()->with('warning', "Mohon tunggu {$sisaCooldown} detik sebelum mengirim ulang kode OTP.");
        }

        // Batasi jumlah pengiriman ulang per akun agar email tidak dibanjiri.
        $resendKey = 'otp-resend:'.$user->id;
        $batasPerJam = $this->emailVerification->maxResendPerHour();

        if (RateLimiter::tooManyAttempts($resendKey, $batasPerJam)) {
            $sisaDetik = max(1, (int) ceil(RateLimiter::availableIn($resendKey)));
            $sisaMenit = max(1, (int) ceil($sisaDetik / 60));

            return back()->with('error', "Batas pengiriman ulang kode OTP tercapai. Silakan coba lagi dalam {$sisaMenit} menit.");
        }

        RateLimiter::hit($resendKey, 3600);

        $terkirim = $this->emailVerification->sendCode($user);

        if (! $terkirim) {
            return back()->with('error', 'Kode OTP gagal dikirim. '.$this->emailVerification->lastFailureMessage());
        }

        return back()->with('success', 'Kode OTP baru telah dikirim ke email '.$user->email.'.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    private function redirectBasedOnRole(User $user)
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'kepala_sekolah' => redirect()->route('kepala-sekolah.dashboard'),
            default => redirect()->route('calon-murid.dashboard'),
        };
    }
}
