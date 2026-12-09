<?php

namespace App\Http\Middleware;

use App\Services\VisitRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat kunjungan halaman publik (docs/ARSITEKTUR.md K-06): hanya GET dengan
 * respons 200 HTML, bukan admin/feed/aset, dan bukan admin yang sedang login.
 */
final class RecordPageView
{
    /** Pola path yang tidak pernah dicatat (selain pemeriksaan tipe konten). */
    private const DIKECUALIKAN = ['admin', 'admin/*', 'feed', 'sitemap.xml', 'robots.txt', 'cv/unduh', 'build/*', 'storage/*'];

    public function __construct(private readonly VisitRecorder $recorder) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->layakDicatat($request, $response)) {
            $this->recorder->record($request, 'pageview');
        }

        return $response;
    }

    private function layakDicatat(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->is(...self::DIKECUALIKAN)
            && ! $request->user()?->is_admin;
    }
}
