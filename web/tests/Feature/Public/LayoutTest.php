<?php

it('memakai struktur halaman yang aksesibel', function () {
    $this->get(route('beranda'))
        ->assertOk()
        ->assertSee('<html lang="id"', false)
        ->assertSee('<a href="#konten"', false)
        ->assertSee('<main id="konten"', false)
        ->assertSee('<header', false)
        ->assertSee('<footer', false)
        ->assertSee('<nav id="menu-utama" aria-label="Menu utama"', false);
});

it('menampilkan tautan Kebijakan Privasi di footer', function () {
    $this->get(route('beranda'))
        ->assertSee('href="'.route('privasi').'"', false)
        ->assertSeeText('Kebijakan Privasi');
});

it('menandai menu halaman aktif dengan aria-current', function () {
    $this->get(route('beranda'))
        ->assertSee('href="'.route('beranda').'" aria-current="page"', false);
});

it('hanya menampilkan menu yang route-nya sudah ada', function () {
    config(['portofolio.navigasi' => [
        ['label' => 'Beranda', 'route' => 'beranda'],
        ['label' => 'Halaman Hantu', 'route' => 'route.yang.belum.ada'],
    ]]);

    $this->get(route('beranda'))
        ->assertOk()
        ->assertSeeText('Beranda')
        ->assertDontSeeText('Halaman Hantu');
});

it('menyediakan tombol menu mobile dan tombol tema yang aksesibel', function () {
    $this->get(route('beranda'))
        ->assertSee('aria-controls="menu-utama"', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('data-theme-toggle', false)
        ->assertSee('aria-pressed="false"', false);
});

it('memasang skrip tema sebelum stylesheet agar tidak berkedip', function () {
    $html = (string) $this->get(route('beranda'))->getContent();

    expect(strpos($html, 'localStorage'))->toBeLessThan(strpos($html, '</head>'));
    expect($html)->toContain("'portofolio-tema'");
});

it('mengisi title, description, dan canonical tanpa query string', function () {
    $this->get(route('privasi').'?utm_source=uji')
        ->assertSee('<title>Kebijakan Privasi · '.config('app.name').'</title>', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.route('privasi').'">', false);
});
