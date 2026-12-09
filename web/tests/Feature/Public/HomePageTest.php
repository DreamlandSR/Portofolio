<?php

use App\Enums\MediaCollection;
use App\Models\Media;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;

function fotoProfil(Profile $profil, string $alt = 'Foto profil'): Media
{
    $media = new Media([
        'collection' => MediaCollection::Photo,
        'path' => 'media/foto.webp',
        'thumb_path' => 'media/foto-thumb.webp',
        'width' => 800,
        'height' => 800,
        'size_bytes' => 1000,
        'alt' => $alt,
    ]);
    $media->mediable()->associate($profil)->save();

    return $media;
}

it('menampilkan nama, headline, intro, dan foto dari profil', function () {
    $profil = Profile::factory()->create([
        'name' => 'Nama Pemilik', 'headline' => 'Penguji Perangkat Lunak', 'intro' => 'Saya suka sistem yang stabil.',
    ]);
    $foto = fotoProfil($profil, 'Nama Pemilik tersenyum');

    $this->get(route('beranda'))
        ->assertOk()
        ->assertSee('<h1', false)
        ->assertSeeText(['Nama Pemilik', 'Penguji Perangkat Lunak', 'Saya suka sistem yang stabil.'])
        ->assertSee('src="'.$foto->url().'"', false)
        ->assertSee('alt="Nama Pemilik tersenyum"', false)
        ->assertSee('width="800" height="800"', false);
});

it('tetap 200 dengan konten default yang wajar tanpa data apa pun', function () {
    $this->get(route('beranda'))
        ->assertOk()
        ->assertSeeText([config('app.name'), config('portofolio.deskripsi_default')])
        ->assertDontSeeText(['Keahlian utama', 'Proyek unggulan'])
        ->assertDontSee('<img', false);
});

it('menampilkan maksimal 8 keahlian utama sesuai urutan', function () {
    Skill::factory()->create(['name' => 'Bukan Utama', 'is_primary' => false, 'sort_order' => 0]);
    foreach (range(1, 9) as $i) {
        Skill::factory()->primary()->create(['name' => "Keahlian {$i}", 'sort_order' => 10 - $i]);
    }

    $respons = $this->get(route('beranda'))->assertOk()->assertSeeText('Keahlian utama');

    $respons->assertSeeTextInOrder(['Keahlian 9', 'Keahlian 8', 'Keahlian 2'])
        ->assertDontSeeText(['Keahlian 1', 'Bukan Utama']);
});

it('menampilkan maksimal 6 proyek unggulan yang terbit sesuai urutan dan tertaut ke detail', function () {
    Project::factory()->featured()->create(['title' => 'Unggulan Draf', 'sort_order' => 0]);
    Project::factory()->published()->create(['title' => 'Terbit Biasa', 'sort_order' => 0]);
    $unggulan = collect(range(1, 7))->map(fn (int $i) => Project::factory()->published()->featured()->create([
        'title' => "Unggulan {$i}", 'sort_order' => $i,
    ]));

    $this->get(route('beranda'))
        ->assertOk()
        ->assertSeeText('Proyek unggulan')
        ->assertSeeTextInOrder(['Unggulan 1', 'Unggulan 2', 'Unggulan 6'])
        ->assertDontSeeText(['Unggulan 7', 'Unggulan Draf', 'Terbit Biasa'])
        ->assertSee('href="'.route('proyek.show', $unggulan[0]).'"', false)
        ->assertSee('href="'.route('proyek.index').'"', false);
});

it('mengarahkan CTA ke halaman Kontak, tanpa membocorkan email lewat mailto', function () {
    Profile::factory()->create(['public_email' => 'halo@contoh.test']);

    $this->get(route('beranda'))
        ->assertSee('href="'.route('kontak').'"', false)
        ->assertSeeText('Hubungi saya')
        ->assertDontSee('mailto:', false);
});

it('tetap menampilkan CTA ke Kontak walau profil belum diisi', function () {
    $this->get(route('beranda'))->assertOk()->assertSee('href="'.route('kontak').'"', false);
});
