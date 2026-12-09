<?php

namespace App\Services;

use App\Services\Exceptions\ServiceRejected;
use App\Services\Exceptions\ServiceUnavailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengirim event kunjungan ke service Rust setelah respons terkirim (`defer()`),
 * sehingga tidak menambah waktu muat halaman. Kegagalan service ditelan dan dicatat
 * ke log tanpa IP/User-Agent. Data dipotong sesuai batas kontrak `EventInput`.
 */
final class VisitRecorder
{
    private const MAKS_PATH = 255;

    private const MAKS_REFERRER = 2048;

    private const MAKS_USER_AGENT = 512;

    public function __construct(private readonly ServiceClient $service) {}

    /**
     * @param  'pageview'|'cv_download'  $kind
     */
    public function record(Request $request, string $kind): void
    {
        $path = '/'.ltrim($request->path(), '/');
        if (mb_strlen($path) > self::MAKS_PATH) {
            return;
        }

        $referrer = $request->headers->get('referer');
        $data = [
            'kind' => $kind,
            'path' => $path,
            // Referrer terlalu panjang dibuang (bukan dipotong) agar tidak menjadi URL rusak.
            'referrer' => is_string($referrer) && $referrer !== '' && mb_strlen($referrer) <= self::MAKS_REFERRER ? $referrer : null,
            'user_agent' => Str::limit((string) $request->userAgent(), self::MAKS_USER_AGENT, ''),
            'ip' => (string) $request->ip(),
            'occurred_at' => now()->utc()->toIso8601String(),
        ];

        defer(function () use ($data): void {
            try {
                $this->service->recordEvent(
                    $data['kind'],
                    $data['path'],
                    $data['referrer'],
                    $data['user_agent'],
                    $data['ip'],
                    $data['occurred_at'],
                );
            } catch (ServiceUnavailable|ServiceRejected $e) {
                Log::warning('Pencatatan kunjungan gagal.', [
                    'galat' => $e::class,
                    'status' => $e->status,
                    'kind' => $data['kind'],
                ]);
            } catch (Throwable $e) {
                Log::warning('Pencatatan kunjungan gagal.', ['galat' => $e::class, 'kind' => $data['kind']]);
            }
        });
    }
}
