<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    /**
     * Pastikan calon murid sudah memverifikasi email sebelum mengakses
     * fitur pendaftaran.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->role === 'calon_murid' && ! $user->hasVerifiedEmail()) {
            session(['verification_email' => $user->email]);

            $message = 'Silakan verifikasi email Anda terlebih dahulu sebelum melanjutkan pendaftaran.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->route('verification.notice')->with('warning', $message);
        }

        return $next($request);
    }
}
