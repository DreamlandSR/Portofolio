<?php

use App\Models\Skill;
use App\Models\User;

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
