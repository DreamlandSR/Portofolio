<?php

use App\Services\Exceptions\ServiceRejected;
use App\Services\Exceptions\ServiceUnavailable;
use App\Services\ServiceClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

const TOKEN_UJI = 'token-uji-rahasia-0123456789abcdef0123';

beforeEach(function () {
    config([
        'services.internal.url' => 'http://127.0.0.1:8090',
        'services.internal.token' => TOKEN_UJI,
    ]);
});

function klien(): ServiceClient
{
    return app(ServiceClient::class);
}

/**
 * Menjalankan aksi yang diharapkan melempar exception, lalu mengembalikannya.
 */
function tangkap(Closure $aksi): Throwable
{
    try {
        $aksi();
    } catch (Throwable $e) {
        return $e;
    }

    throw new RuntimeException('Exception yang diharapkan tidak terjadi.');
}

/**
 * Semua pesan di rantai exception (termasuk exception sebelumnya).
 */
function semuaPesan(Throwable $e): string
{
    $pesan = [];
    for ($saatIni = $e; $saatIni !== null; $saatIni = $saatIni->getPrevious()) {
        $pesan[] = $saatIni->getMessage();
    }

    return implode("\n", $pesan);
}

describe('health()', function () {
    it('bernilai true bila service menjawab ok', function () {
        Http::fake(['127.0.0.1:8090/health' => Http::response('ok')]);

        expect(klien()->health())->toBeTrue();
    });

    it('bernilai false bila service menjawab error', function () {
        Http::fake(['127.0.0.1:8090/health' => Http::response('rusak', 500)]);

        expect(klien()->health())->toBeFalse();
    });

    it('bernilai false bila koneksi gagal', function () {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        expect(klien()->health())->toBeFalse();
    });
});

describe('getJson()', function () {
    it('mengirim token Bearer dan meminta JSON ke base URL service', function () {
        Http::fake(['127.0.0.1:8090/v1/contoh*' => Http::response(['hasil' => 1])]);

        expect(klien()->getJson('/v1/contoh', ['dari' => '2026-12-01'], ServiceClient::TIMEOUT_STATS))
            ->toBe(['hasil' => 1]);

        Http::assertSent(fn (Request $request) => $request->url() === 'http://127.0.0.1:8090/v1/contoh?dari=2026-12-01'
            && $request->hasHeader('Authorization', 'Bearer '.TOKEN_UJI)
            && $request->hasHeader('Accept', 'application/json'));
    });

    it('memakai timeout sesuai jenis panggilan', function (int $timeout) {
        $opsiTerkirim = [];
        Http::fake(function (Request $request, array $options) use (&$opsiTerkirim) {
            $opsiTerkirim = $options;

            return Http::response([]);
        });

        klien()->getJson('/v1/contoh', [], $timeout);

        expect($opsiTerkirim['timeout'])->toBe($timeout)
            ->and($opsiTerkirim['connect_timeout'])->toBeLessThanOrEqual($timeout);
    })->with([
        'event' => ServiceClient::TIMEOUT_EVENT,
        'statistik' => ServiceClient::TIMEOUT_STATS,
        'gambar' => ServiceClient::TIMEOUT_GAMBAR,
    ]);

    it('menetapkan timeout event 2 s, statistik 5 s, dan gambar 20 s', function () {
        expect(ServiceClient::TIMEOUT_EVENT)->toBe(2)
            ->and(ServiceClient::TIMEOUT_STATS)->toBe(5)
            ->and(ServiceClient::TIMEOUT_GAMBAR)->toBe(20);
    });

    it('melempar ServiceUnavailable saat timeout atau koneksi gagal', function () {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        $e = tangkap(fn () => klien()->getJson('/v1/contoh', [], ServiceClient::TIMEOUT_STATS));

        expect($e)->toBeInstanceOf(ServiceUnavailable::class)
            ->and($e->getPrevious())->toBeInstanceOf(ConnectionException::class);
    });

    it('melempar ServiceUnavailable untuk respons 5xx dan 408', function (int $status) {
        Http::fake(['*' => Http::response(['error' => ['code' => 'internal_error', 'message' => 'Terjadi kesalahan.']], $status)]);

        $e = tangkap(fn () => klien()->getJson('/v1/contoh', [], ServiceClient::TIMEOUT_STATS));

        expect($e)->toBeInstanceOf(ServiceUnavailable::class)
            ->and($e->status)->toBe($status);
    })->with([500, 502, 503, 408]);

    it('melempar ServiceRejected dengan kode error dari service untuk 401', function () {
        Http::fake(['*' => Http::response(['error' => ['code' => 'unauthorized', 'message' => 'Tidak diizinkan.']], 401)]);

        $e = tangkap(fn () => klien()->getJson('/v1/contoh', [], ServiceClient::TIMEOUT_STATS));

        expect($e)->toBeInstanceOf(ServiceRejected::class)
            ->and($e->status)->toBe(401)
            ->and($e->errorCode)->toBe('unauthorized');
    });

    it('membawa daftar field dari error validasi 422', function () {
        Http::fake(['*' => Http::response(['error' => [
            'code' => 'validation_failed',
            'message' => 'Input tidak valid.',
            'fields' => ['path' => ['Harus diawali "/".']],
        ]], 422)]);

        $e = tangkap(fn () => klien()->getJson('/v1/contoh', [], ServiceClient::TIMEOUT_STATS));

        expect($e)->toBeInstanceOf(ServiceRejected::class)
            ->and($e->errorCode)->toBe('validation_failed')
            ->and($e->fields)->toBe(['path' => ['Harus diawali "/".']]);
    });

    it('memakai kode unknown bila body 4xx bukan format error kontrak', function () {
        Http::fake(['*' => Http::response('bukan json', 404)]);

        $e = tangkap(fn () => klien()->getJson('/v1/contoh', [], ServiceClient::TIMEOUT_STATS));

        expect($e)->toBeInstanceOf(ServiceRejected::class)
            ->and($e->errorCode)->toBe('unknown')
            ->and($e->fields)->toBe([]);
    });

    it('melempar ServiceUnavailable bila respons sukses bukan JSON objek', function () {
        Http::fake(['*' => Http::response('ok')]);

        expect(tangkap(fn () => klien()->getJson('/v1/contoh', [], ServiceClient::TIMEOUT_STATS)))
            ->toBeInstanceOf(ServiceUnavailable::class);
    });
});

describe('kerahasiaan token', function () {
    it('tidak memuat token di pesan exception mana pun', function (Closure $palsu) {
        Http::fake($palsu);

        $e = tangkap(fn () => klien()->getJson('/v1/contoh', [], ServiceClient::TIMEOUT_STATS));

        expect(semuaPesan($e))->not->toContain(TOKEN_UJI);
    })->with([
        'koneksi gagal' => fn () => fn () => throw new ConnectionException('Connection refused'),
        '5xx' => fn () => fn () => Http::response(['error' => ['code' => 'internal_error', 'message' => 'x']], 500),
        '4xx' => fn () => fn () => Http::response(['error' => ['code' => 'unauthorized', 'message' => 'x']], 401),
    ]);

    it('tidak menampilkan token saat objek klien di-dump', function () {
        expect(print_r(klien(), true))->not->toContain(TOKEN_UJI);
    });

    it('tidak mengirim request bila token belum dikonfigurasi', function () {
        config(['services.internal.token' => null]);
        Http::fake();

        expect(tangkap(fn () => klien()->getJson('/v1/contoh', [], ServiceClient::TIMEOUT_STATS)))
            ->toBeInstanceOf(ServiceUnavailable::class);
        expect(klien()->health())->toBeFalse();

        Http::assertNothingSent();
    });
});

describe('optimizeImage()', function () {
    it('mengirim multipart file + lebar dengan token dan timeout gambar, lalu mengurai hasil', function () {
        $opsi = [];
        Http::fake(function (Request $request, array $options) use (&$opsi) {
            $opsi = $options;

            return Http::response(responsOptimasi(800, 600, 240, 180));
        });

        $hasil = klien()->optimizeImage(UploadedFile::fake()->image('a.png', 10, 10), 800, 240);

        expect($hasil->full->width)->toBe(800)
            ->and($hasil->full->height)->toBe(600)
            ->and($hasil->full->bytes)->toBe(webpPalsu('full'))
            ->and($hasil->thumb->width)->toBe(240)
            ->and($hasil->thumb->bytes)->toBe(webpPalsu('thumb'))
            ->and($opsi['timeout'])->toBe(ServiceClient::TIMEOUT_GAMBAR);

        Http::assertSent(function (Request $request) {
            $bagian = collect($request->data())->keyBy('name');

            return $request->url() === 'http://127.0.0.1:8090/v1/images/optimize'
                && $request->method() === 'POST'
                && $request->isMultipart()
                && $request->hasHeader('Authorization', 'Bearer '.TOKEN_UJI)
                && $bagian->has('file')
                && $bagian['max_width']['contents'] === '800'
                && $bagian['thumb_width']['contents'] === '240';
        });
    });

    it('menolak respons yang tidak sesuai kontrak', function (array $respons) {
        Http::fake(['*' => Http::response($respons)]);

        expect(tangkap(fn () => klien()->optimizeImage(UploadedFile::fake()->image('a.png'), 1600, 480)))
            ->toBeInstanceOf(ServiceUnavailable::class);
    })->with([
        'kosong' => [[]],
        'tanpa thumb' => [['full' => responsOptimasi()['full']]],
        'format lain' => [array_replace_recursive(responsOptimasi(), ['full' => ['format' => 'png']])],
        'lebar bukan angka' => [array_replace_recursive(responsOptimasi(), ['thumb' => ['width' => '480']])],
        'base64 rusak' => [responsOptimasi(data: '%%%bukan-base64%%%')],
        'bukan WebP' => [responsOptimasi(data: base64_encode('GIF89a......'))],
        'ukuran tidak cocok' => [array_replace_recursive(responsOptimasi(), ['full' => ['size_bytes' => 1]])],
    ]);

    it('meneruskan penolakan 415 sebagai ServiceRejected', function () {
        Http::fake(['*' => Http::response(['error' => ['code' => 'unsupported_media_type', 'message' => 'x']], 415)]);

        $e = tangkap(fn () => klien()->optimizeImage(UploadedFile::fake()->image('a.png'), 1600, 480));

        expect($e)->toBeInstanceOf(ServiceRejected::class)
            ->and($e->errorCode)->toBe('unsupported_media_type');
    });
});

describe('recordEvent()', function () {
    it('mengirim JSON event sesuai kontrak dengan timeout event', function () {
        $opsi = [];
        Http::fake(function (Request $request, array $options) use (&$opsi) {
            $opsi = $options;

            return Http::response(['recorded' => true], 202);
        });

        $tercatat = klien()->recordEvent('pageview', '/proyek', 'https://www.linkedin.com/', 'Mozilla/5.0', '203.0.113.10', '2026-12-12T08:00:00+00:00');

        expect($tercatat)->toBeTrue()
            ->and($opsi['timeout'])->toBe(ServiceClient::TIMEOUT_EVENT);
        Http::assertSent(fn (Request $r) => $r->url() === 'http://127.0.0.1:8090/v1/events'
            && $r->method() === 'POST'
            && $r->isJson()
            && $r->hasHeader('Authorization', 'Bearer '.TOKEN_UJI)
            && $r->data() === [
                'kind' => 'pageview',
                'path' => '/proyek',
                'referrer' => 'https://www.linkedin.com/',
                'user_agent' => 'Mozilla/5.0',
                'ip' => '203.0.113.10',
                'occurred_at' => '2026-12-12T08:00:00+00:00',
            ]);
    });

    it('tidak mengirim referrer dan occurred_at yang kosong', function () {
        Http::fake(['*' => Http::response(['recorded' => false], 202)]);

        expect(klien()->recordEvent('cv_download', '/cv/unduh', null, 'UA', '2001:db8::1', null))->toBeFalse();

        Http::assertSent(fn (Request $r) => ! array_key_exists('referrer', $r->data()) && ! array_key_exists('occurred_at', $r->data()));
    });

    it('melempar ServiceUnavailable bila respons tidak sesuai kontrak', function () {
        Http::fake(['*' => Http::response(['ok' => 1], 202)]);

        expect(tangkap(fn () => klien()->recordEvent('pageview', '/', null, 'UA', '1.2.3.4', null)))
            ->toBeInstanceOf(ServiceUnavailable::class);
    });
});

describe('stats()', function () {
    $valid = fn (): array => [
        'range' => ['from' => '2026-12-01', 'to' => '2026-12-03', 'interval' => 'day'],
        'summary' => ['pageviews' => 1, 'unique_visitors' => 1, 'cv_downloads' => 0],
        'timeseries' => [], 'top_pages' => [], 'referrers' => [], 'devices' => [], 'browsers' => [], 'countries' => [],
    ];

    it('mengirim query dan timeout statistik, lalu mengembalikan data', function () use ($valid) {
        $opsi = [];
        Http::fake(function (Request $request, array $options) use (&$opsi, $valid) {
            $opsi = $options;

            return Http::response($valid());
        });

        expect(klien()->stats('2026-12-01', '2026-12-03', 'day', 10)['summary']['pageviews'])->toBe(1)
            ->and($opsi['timeout'])->toBe(ServiceClient::TIMEOUT_STATS);
        Http::assertSent(fn (Request $r) => $r->url() === 'http://127.0.0.1:8090/v1/stats?from=2026-12-01&to=2026-12-03&interval=day&limit=10');
    });

    it('menolak respons yang tidak sesuai kontrak', function (string $field, mixed $nilai) use ($valid) {
        $data = $valid();
        $nilai === 'HAPUS' ? Arr::forget($data, $field) : data_set($data, $field, $nilai);
        Http::fake(['*' => Http::response($data)]);

        expect(tangkap(fn () => klien()->stats('2026-12-01', '2026-12-03', 'day', 10)))->toBeInstanceOf(ServiceUnavailable::class);
    })->with([
        'pageviews bukan angka' => ['summary.pageviews', '1'],
        'unique_visitors hilang' => ['summary.unique_visitors', 'HAPUS'],
        'cv_downloads null' => ['summary.cv_downloads', null],
        'timeseries bukan daftar' => ['timeseries', ['a' => 1]],
        'countries hilang' => ['countries', 'HAPUS'],
    ]);
});
