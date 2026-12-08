<?php

use App\Models\Profile;
use App\Models\User;

function dataProfil(array $ganti = []): array
{
    return array_merge([
        'name' => 'Nama Contoh',
        'headline' => 'Quality Assurance',
        'intro' => 'Perkenalan singkat.',
        'bio_md' => "## Tentang\n\nBio **lengkap**.",
        'public_email' => 'halo@contoh.test',
        'linkedin_url' => 'https://www.linkedin.com/in/contoh',
        'github_url' => 'https://github.com/contoh',
    ], $ganti);
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

it('menampilkan form profil kosong bila belum ada data', function () {
    $this->actingAs($this->admin)->get(route('admin.profil.edit'))
        ->assertOk()
        ->assertSee('name="bio_md"', false)
        ->assertSee('action="'.route('admin.profil.update').'"', false);
});

it('menampilkan nilai profil yang tersimpan di form', function () {
    Profile::factory()->create(['headline' => 'Penguji Perangkat Lunak']);

    $this->actingAs($this->admin)->get(route('admin.profil.edit'))
        ->assertOk()
        ->assertSee('value="Penguji Perangkat Lunak"', false);
});

it('menyimpan profil dan merender bio ke HTML', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.profil.update'), dataProfil())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.profil.edit'))
        ->assertSessionHas('sukses');

    $profil = Profile::query()->sole();
    expect($profil->name)->toBe('Nama Contoh')
        ->and($profil->bio_html)->toContain('<h2>Tentang</h2>')
        ->and($profil->bio_html)->toContain('<strong>lengkap</strong>');
});

it('memperbarui baris yang sama, tidak membuat baris baru', function () {
    Profile::factory()->create();

    $this->actingAs($this->admin)->put(route('admin.profil.update'), dataProfil(['name' => 'Nama Baru']));

    expect(Profile::query()->count())->toBe(1)
        ->and(Profile::query()->sole()->name)->toBe('Nama Baru');
});

it('membuang HTML berbahaya dari bio', function () {
    $this->actingAs($this->admin)->put(route('admin.profil.update'), dataProfil([
        'bio_md' => "<script>alert(1)</script>\n\n[x](javascript:alert(1))",
    ]));

    expect(Profile::query()->sole()->bio_html)
        ->not->toContain('<script')
        ->not->toContain('javascript:');
});

it('mengabaikan bio_html yang dikirim langsung', function () {
    $this->actingAs($this->admin)->put(route('admin.profil.update'), dataProfil([
        'bio_md' => 'aman',
        'bio_html' => '<script>alert(1)</script>',
    ]));

    expect(Profile::query()->sole()->bio_html)->not->toContain('<script');
});

it('menolak input profil yang tidak valid', function (array $ganti, string $field) {
    $this->actingAs($this->admin)
        ->put(route('admin.profil.update'), dataProfil($ganti))
        ->assertSessionHasErrors($field);

    expect(Profile::query()->count())->toBe(0);
})->with([
    'nama kosong' => [['name' => ''], 'name'],
    'headline kosong' => [['headline' => ''], 'headline'],
    'intro > 500' => [['intro' => str_repeat('a', 501)], 'intro'],
    'email rusak' => [['public_email' => 'bukan-email'], 'public_email'],
    'linkedin domain lain' => [['linkedin_url' => 'https://contoh.test/in/saya'], 'linkedin_url'],
    'linkedin http' => [['linkedin_url' => 'http://www.linkedin.com/in/contoh'], 'linkedin_url'],
    'linkedin javascript' => [['linkedin_url' => 'javascript:alert(1)'], 'linkedin_url'],
    'linkedin domain mirip' => [['linkedin_url' => 'https://linkedin.com.jahat.test/in/x'], 'linkedin_url'],
    'github domain lain' => [['github_url' => 'https://gitlab.com/contoh'], 'github_url'],
    'github subdomain palsu' => [['github_url' => 'https://evilgithub.com/contoh'], 'github_url'],
]);

it('menerima tautan sosial dan email publik yang kosong', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.profil.update'), dataProfil(['public_email' => '', 'linkedin_url' => '', 'github_url' => '']))
        ->assertSessionHasNoErrors();

    expect(Profile::query()->sole()->github_url)->toBeNull();
});
