<?php

use App\Models\Category;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Post;
use App\Models\Project;
use App\Models\Skill;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Auth\Middleware\Authorize;

/**
 * @return array<string, array{0: string, 1: Closure(): string}>
 */
function aksiKontenAdmin(): array
{
    return [
        'profil edit' => ['get', fn () => route('admin.profil.edit')],
        'profil update' => ['put', fn () => route('admin.profil.update')],
        'keahlian index' => ['get', fn () => route('admin.keahlian.index')],
        'keahlian create' => ['get', fn () => route('admin.keahlian.create')],
        'keahlian store' => ['post', fn () => route('admin.keahlian.store')],
        'keahlian edit' => ['get', fn () => route('admin.keahlian.edit', Skill::factory()->create())],
        'keahlian update' => ['put', fn () => route('admin.keahlian.update', Skill::factory()->create())],
        'keahlian destroy' => ['delete', fn () => route('admin.keahlian.destroy', Skill::factory()->create())],
        'pengalaman index' => ['get', fn () => route('admin.pengalaman.index')],
        'pengalaman create' => ['get', fn () => route('admin.pengalaman.create')],
        'pengalaman store' => ['post', fn () => route('admin.pengalaman.store')],
        'pengalaman edit' => ['get', fn () => route('admin.pengalaman.edit', Experience::factory()->create())],
        'pengalaman update' => ['put', fn () => route('admin.pengalaman.update', Experience::factory()->create())],
        'pengalaman destroy' => ['delete', fn () => route('admin.pengalaman.destroy', Experience::factory()->create())],
        'pendidikan index' => ['get', fn () => route('admin.pendidikan.index')],
        'pendidikan create' => ['get', fn () => route('admin.pendidikan.create')],
        'pendidikan store' => ['post', fn () => route('admin.pendidikan.store')],
        'pendidikan edit' => ['get', fn () => route('admin.pendidikan.edit', Education::factory()->create())],
        'pendidikan update' => ['put', fn () => route('admin.pendidikan.update', Education::factory()->create())],
        'pendidikan destroy' => ['delete', fn () => route('admin.pendidikan.destroy', Education::factory()->create())],
        'proyek index' => ['get', fn () => route('admin.proyek.index')],
        'proyek create' => ['get', fn () => route('admin.proyek.create')],
        'proyek store' => ['post', fn () => route('admin.proyek.store')],
        'proyek edit' => ['get', fn () => route('admin.proyek.edit', Project::factory()->create())],
        'proyek update' => ['put', fn () => route('admin.proyek.update', Project::factory()->create())],
        'proyek destroy' => ['delete', fn () => route('admin.proyek.destroy', Project::factory()->create())],
        'artikel index' => ['get', fn () => route('admin.artikel.index')],
        'artikel create' => ['get', fn () => route('admin.artikel.create')],
        'artikel store' => ['post', fn () => route('admin.artikel.store')],
        'artikel edit' => ['get', fn () => route('admin.artikel.edit', Post::factory()->create())],
        'artikel update' => ['put', fn () => route('admin.artikel.update', Post::factory()->create())],
        'artikel destroy' => ['delete', fn () => route('admin.artikel.destroy', Post::factory()->create())],
        'kategori index' => ['get', fn () => route('admin.kategori.index')],
        'kategori store' => ['post', fn () => route('admin.kategori.store')],
        'kategori update' => ['put', fn () => route('admin.kategori.update', Category::factory()->create())],
        'kategori destroy' => ['delete', fn () => route('admin.kategori.destroy', Category::factory()->create())],
        'tag index' => ['get', fn () => route('admin.tag.index')],
        'tag store' => ['post', fn () => route('admin.tag.store')],
        'tag update' => ['put', fn () => route('admin.tag.update', Tag::factory()->create())],
        'tag destroy' => ['delete', fn () => route('admin.tag.destroy', Tag::factory()->create())],
    ];
}

it('mengarahkan tamu ke login', function (string $method, Closure $url) {
    $this->{$method}($url())->assertRedirect(route('login'));
})->with(aksiKontenAdmin());

it('menolak user non-admin dengan 403', function (string $method, Closure $url) {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)->{$method}($url())->assertForbidden();
})->with(aksiKontenAdmin());

it('tidak mengubah data bila non-admin mencoba menghapus', function () {
    $keahlian = Skill::factory()->create();
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)->delete(route('admin.keahlian.destroy', $keahlian))->assertForbidden();

    expect(Skill::query()->count())->toBe(1);
});

it('menolak policy untuk non-admin walau middleware dilewati', function () {
    $user = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $keahlian = Skill::factory()->create();

    expect($user->can('viewAny', Skill::class))->toBeFalse()
        ->and($user->can('update', $keahlian))->toBeFalse()
        ->and($user->can('delete', $keahlian))->toBeFalse()
        ->and($admin->can('update', $keahlian))->toBeTrue()
        ->and($admin->can('create', Skill::class))->toBeTrue();
});

it('menampilkan menu Profil dan Keahlian dengan penanda halaman aktif', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $keahlian = Skill::factory()->create();

    $this->actingAs($admin)->get(route('admin.keahlian.edit', $keahlian))
        ->assertSee('href="'.route('admin.keahlian.index').'" aria-current="page"', false)
        ->assertSee('href="'.route('admin.profil.edit').'"', false)
        ->assertDontSee('href="'.route('admin.profil.edit').'" aria-current="page"', false);
});

it('menolak policy pengalaman dan pendidikan untuk non-admin', function () {
    $user = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $pengalaman = Experience::factory()->create();
    $pendidikan = Education::factory()->create();

    foreach (['update', 'delete'] as $aksi) {
        expect($user->can($aksi, $pengalaman))->toBeFalse()
            ->and($user->can($aksi, $pendidikan))->toBeFalse()
            ->and($admin->can($aksi, $pengalaman))->toBeTrue()
            ->and($admin->can($aksi, $pendidikan))->toBeTrue();
    }

    expect($user->can('create', Experience::class))->toBeFalse()
        ->and($user->can('viewAny', Education::class))->toBeFalse();
});

it('tetap menolak non-admin lewat Gate di controller bila middleware can:admin terlewat', function (string $method, Closure $url) {
    $user = User::factory()->withTwoFactor()->create();

    $this->withoutMiddleware(Authorize::class)
        ->actingAs($user)->{$method}($url())
        ->assertForbidden();
})->with(aksiKontenAdmin());
