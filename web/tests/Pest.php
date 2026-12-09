<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Isi WebP palsu yang lolos pemeriksaan header (RIFF....WEBP).
 */
function webpPalsu(string $penanda): string
{
    return 'RIFF'.pack('V', 4 + strlen($penanda)).'WEBP'.$penanda;
}

/**
 * Respons sukses `POST /v1/images/optimize` sesuai contoh di docs/api/openapi.yaml.
 *
 * @return array<string, array<string, mixed>>
 */
function responsOptimasi(int $lebar = 1600, int $tinggi = 900, int $lebarThumb = 480, int $tinggiThumb = 270, ?string $data = null): array
{
    $varian = fn (int $w, int $h, string $isi): array => [
        'format' => 'webp',
        'width' => $w,
        'height' => $h,
        // size_bytes selalu sesuai data yang dikirim, agar test hanya menguji satu hal.
        'size_bytes' => strlen($data !== null ? (string) base64_decode($data, true) : $isi),
        'data_base64' => $data ?? base64_encode($isi),
    ];

    return [
        'full' => $varian($lebar, $tinggi, webpPalsu('full')),
        'thumb' => $varian($lebarThumb, $tinggiThumb, webpPalsu('thumb')),
    ];
}
