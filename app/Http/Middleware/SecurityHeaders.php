<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar untuk semua respons web:
 * - X-Frame-Options: DENY        -> anti clickjacking halaman admin/verifikasi.
 * - X-Content-Type-Options       -> cegah MIME-sniffing.
 * - Referrer-Policy              -> batasi kebocoran URL (bisa memuat token) ke pihak ketiga.
 * CSP sengaja belum dipasang agar tidak memecah inline style halaman; menyusul.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
