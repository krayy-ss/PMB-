<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminMiddleware
{
    /**
     * Hanya Super Admin yang boleh mengakses menu pengaturan hak akses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak. Menu ini hanya dapat diakses oleh Super Admin.');
        }

        return $next($request);
    }
}
