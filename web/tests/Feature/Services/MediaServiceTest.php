<?php

use App\Enums\MediaCollection;
use App\Models\Media;
use App\Models\Profile;
use App\Services\Exceptions\MediaUploadFailed;
use App\Services\MediaService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['services.internal.url' => 'http://127.0.0.1:8090', 'services.internal.token' => str_repeat('t', 40)]);
    Storage::fake('public');
    $this->profil = Profile::factory()->create();
});

function mediaService(): MediaService
{
    return app(MediaService::class);
}

function fotoUnggahan(): UploadedFile
{
    return UploadedFile::fake()->image('foto saya.jpg', 1200, 900);
}

it('menyimpan full dan thumb WebP bernama UUID di disk public lalu membuat baris Media', function () {
    Http::fake(['*/v1/images/optimize' => Http::response(responsOptimasi(800, 600, 240, 180))]);

    $media = mediaService()->store($this->profil, MediaCollection::Photo, fotoUnggahan(), 'Foto profil');

    expect($media->collection)->toBe(MediaCollection::Photo)
        ->and($media->alt)->toBe('Foto profil')
        ->and([$media->width, $media->height])->toBe([800, 600])
        ->and($media->size_bytes)->toBe(strlen(webpPalsu('full')))
        ->and($media->path)->toMatch('/^media\/[0-9a-f-]{36}\.webp$/')
        ->and($media->thumb_path)->toBe(str_replace('.webp', '-thumb.webp', $media->path))
        ->and($media->mediable->is($this->profil))->toBeTrue();

    Storage::disk('public')->assertExists([$media->path, $media->thumb_path]);
    expect(Storage::disk('public')->get($media->path))->toBe(webpPalsu('full'))
        ->and(Storage::disk('public')->get($media->thumb_path))->toBe(webpPalsu('thumb'));
});

it('memakai lebar sesuai koleksi saat memanggil service', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);

    mediaService()->store($this->profil, MediaCollection::Photo, fotoUnggahan(), 'Foto');

    Http::assertSent(function (Request $request) {
        $bagian = collect($request->data())->keyBy('name');

        return $bagian['max_width']['contents'] === '800'
            && $bagian['thumb_width']['contents'] === '240';
    });
});

it('gagal dengan pesan jelas tanpa sisa file atau baris saat service tidak tersedia', function (Closure $palsu, string $pesan) {
    Http::fake($palsu);

    expect(fn () => mediaService()->store($this->profil, MediaCollection::Photo, fotoUnggahan(), 'Foto'))
        ->toThrow(MediaUploadFailed::class, $pesan);

    expect(Media::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    '503 sibuk' => [fn () => fn () => Http::response(['error' => ['code' => 'busy', 'message' => 'x']], 503, ['Retry-After' => '2']), 'sedang tidak tersedia'],
    'timeout' => [fn () => fn () => throw new ConnectionException('cURL error 28: Operation timed out'), 'sedang tidak tersedia'],
    '500' => [fn () => fn () => Http::response(['error' => ['code' => 'internal_error', 'message' => 'x']], 500), 'sedang tidak tersedia'],
    '415 rusak' => [fn () => fn () => Http::response(['error' => ['code' => 'unsupported_media_type', 'message' => 'x']], 415), 'tidak didukung atau file rusak'],
    '413 terlalu besar' => [fn () => fn () => Http::response(['error' => ['code' => 'payload_too_large', 'message' => 'x']], 413), 'terlalu besar'],
    'respons tidak sesuai kontrak' => [fn () => fn () => Http::response(['full' => ['format' => 'png']]), 'sedang tidak tersedia'],
    'base64 bukan WebP' => [fn () => fn () => Http::response(responsOptimasi(data: base64_encode('bukan webp'))), 'sedang tidak tersedia'],
]);

it('menghapus file yang sudah tertulis bila pembuatan baris gagal', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);
    Media::creating(fn () => throw new RuntimeException('DB gagal'));

    expect(fn () => mediaService()->store($this->profil, MediaCollection::Photo, fotoUnggahan(), 'Foto'))
        ->toThrow(RuntimeException::class, 'DB gagal');

    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('mengganti media lama di koleksi yang sama beserta filenya', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);
    $lama = mediaService()->store($this->profil, MediaCollection::Photo, fotoUnggahan(), 'Lama');

    $baru = mediaService()->store($this->profil, MediaCollection::Photo, fotoUnggahan(), 'Baru', replace: true);

    expect(Media::query()->pluck('id')->all())->toBe([$baru->id]);
    Storage::disk('public')->assertMissing([$lama->path, $lama->thumb_path]);
    Storage::disk('public')->assertExists([$baru->path, $baru->thumb_path]);
});

it('menghapus media beserta kedua filenya', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);
    $media = mediaService()->store($this->profil, MediaCollection::Photo, fotoUnggahan(), 'Foto');

    mediaService()->delete($media);

    expect(Media::query()->count())->toBe(0);
    Storage::disk('public')->assertMissing([$media->path, $media->thumb_path]);
});
