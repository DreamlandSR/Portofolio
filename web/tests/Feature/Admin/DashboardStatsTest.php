<?php

use App\Models\User;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Contoh respons `GET /v1/stats` dari docs/api/openapi.yaml.
 *
 * @return array<string, mixed>
 */
function contohStats(array $ganti = []): array
{
    return array_replace([
        'range' => ['from' => '2026-12-01', 'to' => '2026-12-03', 'interval' => 'day'],
        'summary' => ['pageviews' => 120, 'unique_visitors' => 45, 'cv_downloads' => 3],
        'timeseries' => [
            ['period' => '2026-12-01', 'pageviews' => 40, 'unique_visitors' => 15],
            ['period' => '2026-12-02', 'pageviews' => 35, 'unique_visitors' => 14],
            ['period' => '2026-12-03', 'pageviews' => 45, 'unique_visitors' => 16],
        ],
        'top_pages' => [['path' => '/', 'pageviews' => 50], ['path' => '/proyek', 'pageviews' => 30]],
        'referrers' => [['host' => 'www.linkedin.com', 'pageviews' => 20], ['host' => null, 'pageviews' => 70]],
        'devices' => [['device' => 'mobile', 'pageviews' => 80], ['device' => 'desktop', 'pageviews' => 40]],
        'browsers' => [['browser' => 'Chrome', 'pageviews' => 90], ['browser' => 'Safari', 'pageviews' => 30]],
        'countries' => [],
    ], $ganti);
}

beforeEach(function () {
    config(['services.internal.url' => 'http://127.0.0.1:8090', 'services.internal.token' => str_repeat('t', 40)]);
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    Carbon::setTestNow('2026-12-12 15:00:00');
});

afterEach(fn () => Carbon::setTestNow());

it('menampilkan ringkasan, grafik aksesibel, tabel data, dan daftar teratas', function () {
    Http::fake(['*/v1/stats*' => Http::response(contohStats())]);

    $html = $this->actingAs($this->admin)->get(route('admin.dasbor'))
        ->assertOk()
        ->assertSee('data-angka="Kunjungan">120<', false)
        ->assertSee('data-angka="Pengunjung unik">45<', false)
        ->assertSee('data-angka="Unduhan CV">3<', false)
        ->assertSee('role="img" aria-labelledby="grafik-judul"', false)
        ->assertSee('<title id="grafik-judul">Grafik garis kunjungan dan pengunjung unik per hari, 3 periode, total 120 kunjungan.', false)
        ->assertSee('<title>2 Desember 2026: 35 kunjungan, 14 pengunjung unik</title>', false)
        ->assertSeeText(['Tampilkan tabel data', '3 Desember 2026', 'Halaman terpopuler', '/proyek', 'www.linkedin.com', 'Langsung / tidak diketahui', 'Ponsel', '(67%)', 'Chrome'])
        ->assertSeeText('Pengunjung unik dihitung per hari')
        ->getContent();

    expect($html)->not->toContain('style="')
        ->and($html)->not->toContain('Negara');
});

it('menampilkan bagian negara bila ada datanya', function () {
    Http::fake(['*' => Http::response(contohStats(['countries' => [['country' => 'ID', 'pageviews' => 100]]]))]);

    $this->actingAs($this->admin)->get(route('admin.dasbor'))->assertSeeText(['Negara', 'ID']);
});

it('memetakan rentang ke parameter API', function (string $rentang, string $from, string $interval) {
    Http::fake(['*' => Http::response(contohStats())]);

    $this->actingAs($this->admin)->get(route('admin.dasbor', ['rentang' => $rentang]))
        ->assertOk()
        ->assertSee('rentang='.($rentang === 'acak' ? '30h' : $rentang).'" aria-current="page"', false);

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/v1/stats')
        && $r['from'] === $from && $r['to'] === '2026-12-12' && $r['interval'] === $interval && (int) $r['limit'] === 10
        && $r->hasHeader('Authorization', 'Bearer '.str_repeat('t', 40)));
})->with([
    '7 hari' => ['7h', '2026-12-06', 'day'],
    '30 hari' => ['30h', '2026-11-13', 'day'],
    '12 bulan' => ['12b', '2026-01-01', 'month'],
    'tidak valid → default 30 hari' => ['acak', '2026-11-13', 'day'],
]);

it('memberi label bulan untuk rentang 12 bulan', function () {
    Http::fake(['*' => Http::response(contohStats([
        'range' => ['from' => '2026-01-01', 'to' => '2026-12-12', 'interval' => 'month'],
        'timeseries' => [['period' => '2026-11-01', 'pageviews' => 10, 'unique_visitors' => 4], ['period' => '2026-12-01', 'pageviews' => 20, 'unique_visitors' => 9]],
    ]))]);

    $this->actingAs($this->admin)->get(route('admin.dasbor', ['rentang' => '12b']))
        ->assertSeeText(['Kunjungan per bulan', 'Desember 2026'])
        ->assertSee('<title>November 2026: 10 kunjungan, 4 pengunjung unik</title>', false);
});

it('tetap 200 dengan pesan bila service tidak tersedia', function (Closure $palsu) {
    Http::fake($palsu);

    $this->actingAs($this->admin)->get(route('admin.dasbor'))
        ->assertOk()
        ->assertSee('role="status"', false)
        ->assertSeeText('Statistik sedang tidak tersedia.')
        ->assertDontSee('role="img"', false);
})->with([
    '503' => fn () => fn () => Http::response(['error' => ['code' => 'busy', 'message' => 'x']], 503),
    'timeout' => fn () => fn () => throw new ConnectionException('cURL error 28: Operation timed out'),
    '422' => fn () => fn () => Http::response(['error' => ['code' => 'validation_failed', 'message' => 'x']], 422),
    'respons rusak' => fn () => fn () => Http::response(['summary' => ['pageviews' => 'banyak']]),
]);

it('menampilkan grafik satu periode tanpa galat', function () {
    Http::fake(['*' => Http::response(contohStats([
        'timeseries' => [['period' => '2026-12-12', 'pageviews' => 0, 'unique_visitors' => 0]],
        'top_pages' => [], 'referrers' => [], 'devices' => [], 'browsers' => [],
        'summary' => ['pageviews' => 0, 'unique_visitors' => 0, 'cv_downloads' => 0],
    ]))]);

    $this->actingAs($this->admin)->get(route('admin.dasbor'))
        ->assertOk()
        ->assertSee('role="img"', false)
        ->assertSeeText('Belum ada data pada rentang ini.');
});

it('menolak non-admin', function () {
    Http::fake();

    $this->actingAs(User::factory()->withTwoFactor()->create())->get(route('admin.dasbor'))->assertForbidden();
    $this->withoutMiddleware(Authorize::class)
        ->actingAs(User::factory()->withTwoFactor()->create())->get(route('admin.dasbor'))->assertForbidden();

    Http::assertNothingSent();
});
