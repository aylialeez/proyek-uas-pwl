<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RoleMiddleware: membatasi akses route berdasarkan role pengguna ('admin' atau 'pelanggan'),
 * mengikuti pola autentikasi multilevel pada Praktikum 10.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // Tolak akses jika user belum login atau role tidak sesuai izin route
        if (!$request->user() || !in_array($request->user()->role, $roles)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}