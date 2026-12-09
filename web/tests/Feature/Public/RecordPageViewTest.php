<?php

use App\Http\Middleware\RecordPageView;
use App\Models\Post;
use App\Models\User;
use App\Services\CvService;
use App\Services\VisitRecorder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

const UA_UJI = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0 Safari/537.36';
const IP_UJI = '203.0.113.77';

beforeEach(function () {
    config(['services.internal.url' => 'http://127.0.0.1:8090', 'services.internal.token' => str_repeat('t', 40)]);
    Http::fake(['*/v1/events' => Http::response(['recorded' => true], 202)]);
    $this->withServerVariables(['REMOTE_ADDR' => IP_UJI])->withHeaders(['User-Agent' => UA_UJI]);
});

/**
 * @return list<array<string, mixed>>
 */
function eventTerkirim(): array
{
    return Http::recorded()
        ->filter(fn (array $pasangan) => str_ends_with($pasangan[0]->url(), '/v1/events'))
        ->map(fn (array $pasangan) => $pasangan[0]->data())
        ->values()
        ->all();
}

it('mengirim event pageview setelah respons, dengan path tanpa query string', function () {
    $this->withHeaders(['Referer' => 'https://www.linkedin.com/feed/'])
        ->get('/proyek?jenis=manual_test&utm_source=x')
        ->assertOk();

    $event = eventTerkirim();
    expect($event)->toHaveCount(1)
        ->and($event[0])->toMatchArray([
            'kind' => 'pageview',
            'path' => '/proyek',
            'referrer' => 'https://www.linkedin.com/feed/',
            'user_agent' => UA_UJI,
            'ip' => IP_UJI,
        ])
        ->and($event[0]['occurred_at'])->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00$/');
});

it('mencatat beranda sebagai "/"', function () {
    $this->get('/')->assertOk();

    expect(eventTerkirim()[0]['path'])->toBe('/');
});

it('memakai IP klien dari X-Forwarded-For hanya bila datang dari proxy tepercaya', function () {
    config(['trustedproxy.proxies' => '127.0.0.1']);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.5'])
        ->get('/')->assertOk();
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.9'])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.6'])
        ->get('/')->assertOk();

    $ip = array_column(eventTerkirim(), 'ip');
    expect($ip)->toBe(['198.51.100.5', '192.0.2.9']);
});

it('tidak mencatat halaman yang dikecualikan atau respons bukan 200 HTML', function (string $method, string $url, int $status) {
    Post::factory()->create(['slug' => 'masih-draf']);

    $this->{$method}($url)->assertStatus($status);

    expect(eventTerkirim())->toBe([]);
})->with([
    '404' => ['get', '/halaman-tidak-ada', 404],
    'draf 404' => ['get', '/blog/masih-draf', 404],
    'feed' => ['get', '/feed', 200],
    'admin login' => ['get', '/admin/login', 200],
    'admin tamu' => ['get', '/admin', 302],
    'kontak POST' => ['post', '/kontak', 302],
]);

it('tidak mencatat kunjungan admin yang sedang login', function () {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create())->get('/')->assertOk();
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create())->get('/admin')->assertOk();

    expect(eventTerkirim())->toBe([]);
});

it('tetap 200 dan mencatat galat tanpa IP/UA bila service mati atau error', function (Closure $palsu) {
    Http::swap(new Factory(app('events')));
    Http::fake($palsu);
    $log = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$log) {
        $log[] = $e->level.' '.$e->message.' '.json_encode($e->context);
    });

    $this->get('/tentang')->assertOk();

    $semua = implode("\n", $log);
    expect($semua)->toContain('Pencatatan kunjungan gagal')
        ->and($semua)->not->toContain(IP_UJI)
        ->and($semua)->not->toContain('Chrome/131');
})->with([
    'timeout' => fn () => fn () => throw new ConnectionException('cURL error 28: Operation timed out after 2000 ms'),
    'galat tak terduga' => fn () => fn () => throw new RuntimeException('galat aneh'),
    '503' => fn () => fn () => Http::response(['error' => ['code' => 'busy', 'message' => 'x']], 503),
    '422' => fn () => fn () => Http::response(['error' => ['code' => 'validation_failed', 'message' => 'x']], 422),
]);

it('memotong data yang melebihi batas kontrak alih-alih membuat service menolak', function () {
    $this->withHeaders(['User-Agent' => str_repeat('a', 600), 'Referer' => 'https://contoh.test/'.str_repeat('b', 2100)])
        ->get('/')->assertOk();

    $event = eventTerkirim()[0];
    expect(mb_strlen($event['user_agent']))->toBe(512)
        ->and($event)->not->toHaveKey('referrer');
});

describe('unduhan CV', function () {
    beforeEach(function () {
        Storage::fake('local');
    });

    it('mengirim event cv_download, bukan pageview', function () {
        app(CvService::class)->store(UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n%%EOF\n"));

        $this->get(route('cv.unduh'))->assertOk();

        $event = eventTerkirim();
        expect($event)->toHaveCount(1)
            ->and($event[0])->toMatchArray(['kind' => 'cv_download', 'path' => '/cv/unduh', 'ip' => IP_UJI]);
    });

    it('tidak mencatat bila CV tidak ada', function () {
        $this->get(route('cv.unduh'))->assertNotFound();

        expect(eventTerkirim())->toBe([]);
    });
});

describe('pengaman middleware (diuji lewat route khusus test)', function () {
    beforeEach(function () {
        Route::middleware(['web', RecordPageView::class])->group(function () {
            Route::get('/uji/html', fn () => response('<p>ok</p>'));
            Route::get('/uji/json', fn () => response()->json(['ok' => true]));
            Route::get('/uji/alih', fn () => redirect('/'));
            Route::get('/admin/uji-publik', fn () => response('<p>admin</p>'));
            Route::post('/uji/kirim', fn () => response('<p>ok</p>'));
        });
    });

    it('mencatat GET 200 HTML', function () {
        $this->get('/uji/html')->assertOk();

        expect(array_column(eventTerkirim(), 'path'))->toBe(['/uji/html']);
    });

    it('tidak mencatat respons non-HTML, pengalihan, path admin, atau POST', function () {
        $this->get('/uji/json')->assertOk();
        $this->get('/uji/alih')->assertRedirect();
        $this->get('/admin/uji-publik')->assertOk();
        $this->post('/uji/kirim')->assertOk();

        expect(eventTerkirim())->toBe([]);
    });
});

it('mengirim event setelah respons (defer), bukan saat request diproses', function () {
    $request = Request::create('/tentang', 'GET', server: ['REMOTE_ADDR' => IP_UJI, 'HTTP_USER_AGENT' => UA_UJI]);

    app(VisitRecorder::class)->record($request, 'pageview');
    Http::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();
    expect(array_column(eventTerkirim(), 'path'))->toBe(['/tentang']);
});
