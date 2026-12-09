<?php

namespace App\Services;

use App\Services\Data\OptimizedImage;
use App\Services\Data\OptimizedImageVariant;
use App\Services\Exceptions\ServiceRejected;
use App\Services\Exceptions\ServiceUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use SensitiveParameter;

/**
 * SATU-SATUNYA jalur web → service Rust (web/AGENTS.md). Mengirim
 * `Authorization: Bearer <SERVICE_TOKEN>` dan memetakan kegagalan ke
 * {@see ServiceUnavailable} (sementara; lakukan degradasi halus) atau
 * {@see ServiceRejected} (4xx; permintaan perlu diperbaiki).
 *
 * Method per endpoint: optimizeImage (T-08b), recordEvent (T-16b),
 * stats (T-17b).
 */
final class ServiceClient
{
    /** Pencatatan event kunjungan: harus cepat, tidak boleh menahan halaman. */
    public const TIMEOUT_EVENT = 2;

    /** Statistik dashboard. */
    public const TIMEOUT_STATS = 5;

    /** Optimasi gambar (sinkron, admin menunggu). */
    public const TIMEOUT_GAMBAR = 20;

    public const TIMEOUT_HEALTH = 2;

    /** Batas waktu membuka koneksi; service berada di loopback. */
    private const TIMEOUT_KONEKSI = 1;

    private readonly string $baseUrl;

    public function __construct(
        string $baseUrl,
        #[SensitiveParameter] private readonly ?string $token,
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Dipakai container (lihat AppServiceProvider).
     */
    public static function fromConfig(): self
    {
        return new self(
            (string) config('services.internal.url', 'http://127.0.0.1:8090'),
            config('services.internal.token'),
        );
    }

    /**
     * True bila service hidup dan konfigurasi lengkap. Tidak pernah melempar exception.
     */
    public function health(): bool
    {
        if (! $this->terkonfigurasi()) {
            return false;
        }

        try {
            $response = $this->http(self::TIMEOUT_HEALTH)->accept('text/plain')->get('/health');
        } catch (ConnectionException) {
            return false;
        }

        return $response->ok() && trim($response->body()) === 'ok';
    }

    /**
     * GET ke endpoint JSON service.
     *
     * @param  array<string, scalar>  $query
     * @return array<string, mixed>
     *
     * @throws ServiceUnavailable
     * @throws ServiceRejected
     */
    public function getJson(string $path, array $query, int $timeout): array
    {
        return $this->json($this->kirim(fn (PendingRequest $http) => $http->get($path, $query), $timeout));
    }

    /**
     * `GET /v1/stats`: statistik agregat untuk dasbor. Struktur dasar diperiksa agar
     * respons rusak menjadi ServiceUnavailable, bukan galat di view.
     *
     * @param  'day'|'week'|'month'  $interval
     * @return array<string, mixed>
     *
     * @throws ServiceUnavailable
     * @throws ServiceRejected
     */
    public function stats(string $from, string $to, string $interval, int $limit): array
    {
        $data = $this->getJson('/v1/stats', ['from' => $from, 'to' => $to, 'interval' => $interval, 'limit' => $limit], self::TIMEOUT_STATS);

        $ringkasan = $data['summary'] ?? null;
        $valid = is_array($ringkasan)
            && is_int($ringkasan['pageviews'] ?? null)
            && is_int($ringkasan['unique_visitors'] ?? null)
            && is_int($ringkasan['cv_downloads'] ?? null)
            && collect(['timeseries', 'top_pages', 'referrers', 'devices', 'browsers', 'countries'])
                ->every(fn (string $kunci): bool => is_array($data[$kunci] ?? null) && array_is_list($data[$kunci]));

        if (! $valid) {
            throw new ServiceUnavailable('Respons statistik tidak sesuai kontrak.');
        }

        return $data;
    }

    /**
     * `POST /v1/events`: catat kunjungan halaman atau unduhan CV. Mengembalikan
     * `recorded` (false bila service menganggapnya bot).
     *
     * @param  'pageview'|'cv_download'  $kind
     *
     * @throws ServiceUnavailable
     * @throws ServiceRejected
     */
    public function recordEvent(
        string $kind,
        string $path,
        ?string $referrer,
        string $userAgent,
        #[SensitiveParameter] string $ip,
        ?string $occurredAt,
    ): bool {
        $data = array_filter([
            'kind' => $kind,
            'path' => $path,
            'referrer' => $referrer,
            'user_agent' => $userAgent,
            'ip' => $ip,
            'occurred_at' => $occurredAt,
        ], fn (?string $nilai): bool => $nilai !== null);

        $hasil = $this->json($this->kirim(fn (PendingRequest $http) => $http->asJson()->post('/v1/events', $data), self::TIMEOUT_EVENT));

        if (! is_bool($hasil['recorded'] ?? null)) {
            throw new ServiceUnavailable('Respons pencatatan event tidak sesuai kontrak.');
        }

        return $hasil['recorded'];
    }

    /**
     * `POST /v1/images/optimize`: mengirim gambar, menerima WebP full + thumb.
     *
     * @throws ServiceUnavailable
     * @throws ServiceRejected
     */
    public function optimizeImage(UploadedFile $file, int $maxWidth, int $thumbWidth): OptimizedImage
    {
        $isi = $file->getContent();

        $data = $this->json($this->kirim(
            fn (PendingRequest $http) => $http
                ->attach('file', $isi, 'gambar')
                ->post('/v1/images/optimize', [
                    'max_width' => (string) $maxWidth,
                    'thumb_width' => (string) $thumbWidth,
                ]),
            self::TIMEOUT_GAMBAR,
        ));

        return new OptimizedImage($this->varian($data['full'] ?? null), $this->varian($data['thumb'] ?? null));
    }

    /**
     * Memvalidasi satu varian sesuai skema `OptimizedImage` dan men-decode datanya.
     *
     * @throws ServiceUnavailable
     */
    private function varian(mixed $data): OptimizedImageVariant
    {
        $bytes = is_array($data) && is_string($data['data_base64'] ?? null)
            ? base64_decode($data['data_base64'], true)
            : false;

        $valid = is_array($data)
            && ($data['format'] ?? null) === 'webp'
            && is_int($data['width'] ?? null) && $data['width'] > 0
            && is_int($data['height'] ?? null) && $data['height'] > 0
            && $bytes !== false
            && ($data['size_bytes'] ?? null) === strlen($bytes)
            && str_starts_with($bytes, 'RIFF')
            && substr($bytes, 8, 4) === 'WEBP';

        if (! $valid) {
            throw new ServiceUnavailable('Respons optimasi gambar tidak sesuai kontrak.');
        }

        return new OptimizedImageVariant($data['width'], $data['height'], $bytes);
    }

    /**
     * Menjalankan request dan memetakan kegagalan ke exception domain.
     *
     * @param  callable(PendingRequest): Response  $request
     *
     * @throws ServiceUnavailable
     * @throws ServiceRejected
     */
    private function kirim(callable $request, int $timeout): Response
    {
        if (! $this->terkonfigurasi()) {
            throw new ServiceUnavailable('Konfigurasi service internal belum lengkap (SERVICE_URL/SERVICE_TOKEN).');
        }

        try {
            $response = $request($this->http($timeout)->acceptJson());
        } catch (ConnectionException $e) {
            throw new ServiceUnavailable(previous: $e);
        }

        if ($response->serverError() || $response->status() === 408) {
            throw new ServiceUnavailable(status: $response->status());
        }

        if ($response->clientError()) {
            /** @var array<string, mixed> $error */
            $error = is_array($response->json('error')) ? $response->json('error') : [];

            throw new ServiceRejected(
                status: $response->status(),
                errorCode: is_string($error['code'] ?? null) ? $error['code'] : 'unknown',
                message: is_string($error['message'] ?? null) ? $error['message'] : 'Permintaan ditolak service internal.',
                fields: $this->fields($error['fields'] ?? null),
            );
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ServiceUnavailable
     */
    private function json(Response $response): array
    {
        $data = $response->json();

        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            throw new ServiceUnavailable('Respons service internal tidak sesuai kontrak.', $response->status());
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    /**
     * @return array<string, list<string>>
     */
    private function fields(mixed $fields): array
    {
        if (! is_array($fields)) {
            return [];
        }

        $hasil = [];
        foreach ($fields as $nama => $pesan) {
            if (is_string($nama) && is_array($pesan)) {
                $hasil[$nama] = array_values(array_filter($pesan, 'is_string'));
            }
        }

        return $hasil;
    }

    private function http(int $timeout): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withToken((string) $this->token)
            ->timeout($timeout)
            ->connectTimeout(min(self::TIMEOUT_KONEKSI, $timeout));
    }

    private function terkonfigurasi(): bool
    {
        return $this->baseUrl !== '' && $this->token !== null && $this->token !== '';
    }

    /**
     * Token tidak ikut tampil saat objek di-dump (print_r/var_dump/dd).
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['baseUrl' => $this->baseUrl, 'token' => $this->terkonfigurasi() ? '[disamarkan]' : null];
    }
}
