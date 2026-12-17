<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = Auth::user();

        if (! $user->isActive()) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Akun Anda sedang dinonaktifkan. Silakan hubungi Super Admin PSB MIC.');
        }

        if (! in_array($user->role, $roles)) {
            // Arahkan ke dashboard sesuai role yang dimiliki
            $redirectRoute = match ($user->role) {
                'admin' => 'admin.dashboard',
                'kepala_sekolah' => 'kepala-sekolah.dashboard',
                default => 'calon-murid.dashboard',
            };

            return redirect()->route($redirectRoute)
                ->with('error', 'Anda tidak memiliki hak akses untuk halaman tersebut.');
        }

        return $next($request);
    }
}
