<?php

namespace App\Http\Middleware;

// File: app/Http/Middleware/SecurityHeaders.php  (FILE BARU — buat folder app/Http/Middleware)
// Header keamanan standar untuk semua halaman panel admin.

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Halaman tidak boleh ditampilkan di dalam iframe situs lain (cegah clickjacking)
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Browser tidak boleh menebak jenis file
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // Alamat lengkap halaman tidak dikirim ke situs lain
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Matikan akses kamera/mikrofon/lokasi yang tidak dipakai
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Paksa HTTPS bila situs sudah memakai HTTPS (aktif di server produksi, T-19)
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}