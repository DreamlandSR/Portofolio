<?php

use App\Models\User;

it('mengarahkan tamu ke halaman login', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/admin', '/admin/keamanan', '/admin/keamanan/kode-pemulihan']);

it('menolak user yang bukan admin dengan 403', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)->get('/admin')
        ->assertForbidden()
        ->assertSeeText('Akses ditolak');
});

it('memaksa admin tanpa 2FA ke halaman Keamanan', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin')
        ->assertRedirect(route('admin.keamanan'))
        ->assertSessionHas('peringatan');

    $this->actingAs($admin)->get(route('admin.keamanan'))->assertOk();
});

it('mengizinkan admin dengan 2FA terkonfirmasi membuka dasbor', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSeeText('Dasbor')
        ->assertSee('href="'.route('admin.dasbor').'" aria-current="page"', false)
        ->assertDontSee('href="'.route('admin.keamanan').'" aria-current="page"', false);
});

it('menandai halaman admin dan login agar tidak diindeks', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->get(route('login'))
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    $this->actingAs($admin)->get('/admin')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('mengarahkan admin yang sudah login dari halaman login ke dasbor', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)->get(route('login'))->assertRedirect('/admin');
});

it('tidak menyediakan registrasi, reset password, verifikasi email, profil, maupun passkey', function () {
    foreach (['register', 'password.request', 'password.reset', 'verification.notice', 'user-profile-information.update'] as $nama) {
        expect(Route::has($nama))->toBeFalse("Route {$nama} seharusnya tidak ada");
    }

    $routePasskey = collect(Route::getRoutes()->getRoutesByName())
        ->keys()
        ->filter(fn (string $nama) => str_contains($nama, 'passkey'));
    expect($routePasskey)->toBeEmpty();

    $this->get('/admin/register')->assertNotFound();
    $this->get('/register')->assertNotFound();
    $this->get('/admin/forgot-password')->assertNotFound();
});
