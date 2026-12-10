<?php

use Illuminate\Support\Facades\Schema;

/*
 * Penjaga T-21: setiap tabel database web harus digolongkan sebagai KONTEN
 * (ikut dipindahkan, didaftar di deploy/konten-tabel.txt) atau DIKECUALIKAN (di bawah).
 * Migrasi tabel baru yang lupa digolongkan membuat test ini gagal, sehingga ekspor konten
 * tidak diam-diam melewatkan konten baru atau ikut membawa data yang tidak boleh pindah.
 */

/** Tabel yang sengaja TIDAK ikut ekspor konten, beserta alasannya. */
const TABEL_DIKECUALIKAN = [
    'users' => 'akun admin dibuat ulang di server (admin:create); secret 2FA terenkripsi APP_KEY lokal',
    'password_reset_tokens' => 'token sementara',
    'sessions' => 'sesi login lokal',
    'cache' => 'cache',
    'cache_locks' => 'cache',
    'jobs' => 'antrean',
    'job_batches' => 'antrean',
    'failed_jobs' => 'antrean',
    'contact_messages' => 'data pribadi pengunjung (UU PDP), terenkripsi APP_KEY lokal',
    'migrations' => 'dikelola artisan migrate; hanya dibandingkan, tidak dipindahkan',
];

function tabelKonten(): array
{
    $baris = file(base_path('../deploy/konten-tabel.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    return array_values(array_filter(array_map('trim', $baris), fn (string $b): bool => $b !== '' && ! str_starts_with($b, '#')));
}

it('menggolongkan setiap tabel sebagai konten atau dikecualikan', function () {
    $semua = Schema::getTableListing(schemaQualified: false);
    $tergolong = [...tabelKonten(), ...array_keys(TABEL_DIKECUALIKAN)];

    expect(array_values(array_diff($semua, $tergolong)))->toBe([]);
});

it('hanya mendaftar tabel yang benar-benar ada', function () {
    $semua = Schema::getTableListing(schemaQualified: false);

    expect(array_values(array_diff(tabelKonten(), $semua)))->toBe([])
        ->and(array_values(array_diff(array_keys(TABEL_DIKECUALIKAN), $semua)))->toBe([]);
});

it('tidak menggolongkan satu tabel di dua tempat dan tidak ada duplikat', function () {
    $konten = tabelKonten();

    expect(array_intersect($konten, array_keys(TABEL_DIKECUALIKAN)))->toBe([])
        ->and($konten)->toBe(array_values(array_unique($konten)));
});

it('tidak pernah memindahkan akun admin atau pesan kontak', function () {
    expect(tabelKonten())->not->toContain('users')
        ->and(tabelKonten())->not->toContain('contact_messages')
        ->and(tabelKonten())->not->toContain('sessions');
});

it('memakai nama tabel yang aman untuk disisipkan ke perintah shell dan SQL', function () {
    foreach (tabelKonten() as $tabel) {
        expect($tabel)->toMatch('/^[a-z][a-z0-9_]*$/');
    }
});
