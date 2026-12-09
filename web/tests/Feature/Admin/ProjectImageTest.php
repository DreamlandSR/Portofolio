<?php

use App\Enums\MediaCollection;
use App\Models\Media;
use App\Models\Project;
use App\Models\User;
use App\Services\MediaService;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config(['services.internal.url' => 'http://127.0.0.1:8090', 'services.internal.token' => str_repeat('t', 40)]);
    Storage::fake('public');
    Http::fake(['*/v1/images/optimize' => Http::response(responsOptimasi())]);
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->proyek = Project::factory()->create();
});

function screenshot(Project $proyek, string $alt = 'Alt'): Media
{
    return app(MediaService::class)->store($proyek, MediaCollection::Screenshots, UploadedFile::fake()->image('s.jpg'), $alt);
}

function unggahScreenshot(Project $proyek, array $ganti = []): TestResponse
{
    return test()->actingAs(test()->admin)
        ->from(route('admin.proyek.edit', $proyek))
        ->post(route('admin.proyek.gambar.store', $proyek), array_merge([
            'image' => UploadedFile::fake()->image('layar.png', 1600, 900),
            'alt' => 'Dasbor hasil uji',
        ], $ganti));
}

it('mengunggah screenshot lewat service; yang pertama menjadi sampul', function () {
    unggahScreenshot($this->proyek)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.proyek.edit', $this->proyek))
        ->assertSessionHas('sukses');
    unggahScreenshot($this->proyek, ['alt' => 'Kedua']);

    $gambar = $this->proyek->screenshots()->get();
    expect($gambar)->toHaveCount(2)
        ->and($gambar->pluck('sort_order')->all())->toBe([1, 2])
        ->and($gambar->pluck('is_cover')->all())->toBe([true, false])
        ->and($gambar[0]->collection)->toBe(MediaCollection::Screenshots);
    Storage::disk('public')->assertExists([$gambar[0]->path, $gambar[0]->thumb_path]);

    Http::assertSent(fn ($r) => collect($r->data())->keyBy('name')['max_width']['contents'] === '1600');
});

it('menampilkan screenshot di halaman ubah proyek', function () {
    $media = screenshot($this->proyek, 'Grafik hasil regresi');

    $this->actingAs($this->admin)->get(route('admin.proyek.edit', $this->proyek))
        ->assertOk()
        ->assertSee('src="'.$media->thumbUrl().'"', false)
        ->assertSee('value="Grafik hasil regresi"', false)
        ->assertSee('enctype="multipart/form-data"', false);
});

it('mewajibkan alt dan file gambar yang valid, tanpa memanggil service', function (array $ganti, string $field) {
    unggahScreenshot($this->proyek, $ganti)->assertSessionHasErrors($field);

    Http::assertNothingSent();
    expect(Media::query()->count())->toBe(0);
})->with([
    'alt kosong' => [['alt' => ''], 'alt'],
    'alt > 200' => [['alt' => str_repeat('a', 201)], 'alt'],
    'tanpa file' => [['image' => null], 'image'],
    'pdf' => [['image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], 'image'],
    '> 5 MB' => [['image' => UploadedFile::fake()->image('a.jpg')->size(5121)], 'image'],
]);

it('menolak screenshot ke-9 tanpa memanggil service', function () {
    foreach (range(1, 8) as $i) {
        screenshot($this->proyek);
    }
    Http::fake();

    unggahScreenshot($this->proyek)->assertSessionHasErrors(['image' => 'Maksimal 8 screenshot per proyek. Hapus salah satu sebelum mengunggah lagi.']);

    Http::assertNothingSent();
    expect($this->proyek->screenshots()->count())->toBe(8);
});

it('menampilkan pesan jelas dan tidak menyimpan apa pun bila service tidak tersedia', function () {
    // Stub ditumpuk dan yang pertama cocok menang; mulai dari factory baru agar stub sukses di beforeEach tidak dipakai.
    Http::swap(new Factory(app('events')));
    Http::fake(['*' => Http::response(['error' => ['code' => 'busy', 'message' => 'x']], 503)]);

    unggahScreenshot($this->proyek)
        ->assertSessionHasErrors(['image' => 'Layanan optimasi gambar sedang tidak tersedia. Coba lagi beberapa saat.'])
        ->assertSessionHasInput('alt', 'Dasbor hasil uji');

    expect(Media::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and($this->proyek->fresh())->not->toBeNull();
});

it('mengubah urutan, sampul, dan alt sekaligus', function () {
    [$a, $b, $c] = [screenshot($this->proyek, 'A'), screenshot($this->proyek, 'B'), screenshot($this->proyek, 'C')];
    $a->update(['is_cover' => true]);

    $this->actingAs($this->admin)
        ->from(route('admin.proyek.edit', $this->proyek))
        ->patch(route('admin.proyek.gambar.update', $this->proyek), [
            'gambar' => [
                $a->id => ['sort_order' => '3', 'alt' => 'A baru'],
                $b->id => ['sort_order' => '1', 'alt' => 'B'],
                $c->id => ['sort_order' => '2', 'alt' => 'C'],
            ],
            'cover' => (string) $c->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.proyek.edit', $this->proyek))
        ->assertSessionHas('sukses');

    $urut = $this->proyek->screenshots()->get();
    expect($urut->pluck('id')->all())->toBe([$b->id, $c->id, $a->id])
        ->and($urut->where('is_cover', true)->pluck('id')->all())->toBe([$c->id])
        ->and($a->fresh()?->alt)->toBe('A baru');
});

it('menolak alt kosong dan media milik proyek lain saat mengatur gambar', function () {
    $milikSendiri = screenshot($this->proyek, 'Sendiri');
    $lain = Project::factory()->create();
    $milikLain = screenshot($lain, 'Milik lain');

    $this->actingAs($this->admin)
        ->patch(route('admin.proyek.gambar.update', $this->proyek), [
            'gambar' => [$milikSendiri->id => ['sort_order' => '1', 'alt' => '']],
            'cover' => (string) $milikSendiri->id,
        ])
        ->assertSessionHasErrors("gambar.{$milikSendiri->id}.alt");

    $this->actingAs($this->admin)
        ->patch(route('admin.proyek.gambar.update', $this->proyek), [
            'gambar' => [$milikLain->id => ['sort_order' => '1', 'alt' => 'Diambil alih']],
            'cover' => (string) $milikLain->id,
        ])
        ->assertSessionHasErrors(['gambar', 'cover']);

    expect($milikLain->fresh()?->alt)->toBe('Milik lain')
        ->and($milikLain->fresh()?->sort_order)->toBe($milikLain->sort_order)
        ->and($milikSendiri->fresh()?->is_cover)->toBeTrue('sampul proyek sendiri tidak berubah');
});

it('memindahkan sampul ke gambar berikutnya saat sampul dihapus', function () {
    $sampul = screenshot($this->proyek);
    $sampul->update(['is_cover' => true]);
    $berikut = screenshot($this->proyek);

    $this->actingAs($this->admin)
        ->from(route('admin.proyek.edit', $this->proyek))
        ->delete(route('admin.media.destroy', $sampul))
        ->assertRedirect(route('admin.proyek.edit', $this->proyek));

    expect($berikut->fresh()?->is_cover)->toBeTrue();
    Storage::disk('public')->assertMissing($sampul->path);
});

it('menolak tamu dan non-admin di route gambar', function (string $method, string $route) {
    $media = screenshot($this->proyek);
    $url = route($route, $this->proyek);
    $data = ['image' => UploadedFile::fake()->image('a.jpg'), 'alt' => 'x', 'gambar' => [$media->id => ['sort_order' => 1, 'alt' => 'x']], 'cover' => $media->id];

    $this->{$method}($url, $data)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->withTwoFactor()->create())->{$method}($url, $data)->assertForbidden();
    $this->withoutMiddleware(Authorize::class)
        ->actingAs(User::factory()->withTwoFactor()->create())->{$method}($url, $data)->assertForbidden();

    expect(Media::query()->count())->toBe(1);
})->with([
    'unggah' => ['post', 'admin.proyek.gambar.store'],
    'atur' => ['patch', 'admin.proyek.gambar.update'],
]);
