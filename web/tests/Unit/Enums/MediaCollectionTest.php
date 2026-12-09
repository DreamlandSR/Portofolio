<?php

use App\Enums\MediaCollection;

it('memakai lebar dalam batas kontrak /v1/images/optimize', function (MediaCollection $koleksi) {
    // openapi.yaml: max_width 320–2560, thumb_width 120–800.
    expect($koleksi->maxWidth())->toBeBetween(320, 2560)
        ->and($koleksi->thumbWidth())->toBeBetween(120, 800)
        ->and($koleksi->thumbWidth())->toBeLessThan($koleksi->maxWidth());
})->with(MediaCollection::cases());

it('memberi varian kecil yang cukup untuk ponsel DPR 2', function () {
    // Sampul/screenshot tampil selebar layar ponsel (±390 px CSS); foto profil 10rem.
    expect(MediaCollection::Cover->thumbWidth())->toBeGreaterThanOrEqual(780)
        ->and(MediaCollection::Screenshots->thumbWidth())->toBeGreaterThanOrEqual(780)
        ->and(MediaCollection::Photo->thumbWidth())->toBeGreaterThanOrEqual(320);
});
