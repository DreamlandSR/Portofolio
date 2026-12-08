<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menambahkan header keamanan ke setiap respons, termasuk Content-Security-Policy
 * dengan nonce per request. Nonce dibagikan ke Vite agar tag <script>/<style>
 * yang dibuat Vite, direktif @fonts, dan skrip inline (Vite::cspNonce()) memakainya.
 *
 * HSTS dipasang di Nginx (lihat docs/ARSITEKTUR.md §12), bukan di sini.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        /** @var Response $response */
        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => $this->contentSecurityPolicy($nonce),
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'X-Frame-Options' => 'DENY',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        ];

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        $scriptSrc = ["'self'", "'nonce-{$nonce}'"];
        $styleSrc = ["'self'", "'nonce-{$nonce}'"];
        $connectSrc = ["'self'"];

        // Dev server Vite (HMR) menyuntikkan <style> lewat JS dan memakai WebSocket.
        // Hanya dilonggarkan di lokal saat `npm run dev` berjalan.
        if (app()->environment('local') && Vite::isRunningHot()) {
            $hot = rtrim((string) file_get_contents(Vite::hotFile()));
            $scriptSrc[] = $hot;
            $styleSrc = ["'self'", "'unsafe-inline'", $hot];
            $connectSrc[] = $hot;
            $connectSrc[] = (string) preg_replace('#^http#', 'ws', $hot);
        }

        /** @var array<string, list<string>> $directives */
        $directives = [
            'default-src' => ["'self'"],
            'script-src' => $scriptSrc,
            'style-src' => $styleSrc,
            'img-src' => ["'self'", 'data:'],
            'font-src' => ["'self'"],
            'connect-src' => $connectSrc,
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'none'"],
        ];

        if (app()->isProduction()) {
            $directives['upgrade-insecure-requests'] = [];
        }

        $parts = [];
        foreach ($directives as $directive => $sources) {
            $parts[] = trim($directive.' '.implode(' ', $sources));
        }

        return implode('; ', $parts);
    }
}
