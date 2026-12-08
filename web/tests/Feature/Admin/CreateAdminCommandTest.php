<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

function jalankanAdminCreate(string $email, string $password, ?string $ulangi = null): mixed
{
    return test()->artisan('admin:create')
        ->expectsQuestion('Nama', 'Admin Uji')
        ->expectsQuestion('Email', $email)
        ->expectsQuestion('Password (minimal 12 karakter)', $password)
        ->expectsQuestion('Ulangi password', $ulangi ?? $password);
}

it('membuat admin dengan email huruf kecil dan password ter-hash', function () {
    jalankanAdminCreate('ADMIN@Contoh.Test', 'password-yang-panjang')->assertSuccessful();

    $admin = User::firstWhere('email', 'admin@contoh.test');
    expect($admin)->not->toBeNull()
        ->and($admin?->is_admin)->toBeTrue()
        ->and($admin?->password)->not->toBe('password-yang-panjang')
        ->and(Hash::check('password-yang-panjang', (string) $admin?->password))->toBeTrue();
});

it('menolak password kurang dari 12 karakter', function () {
    jalankanAdminCreate('admin@contoh.test', 'pendek')->assertFailed();

    expect(User::count())->toBe(0);
});

it('menolak konfirmasi password yang tidak cocok', function () {
    jalankanAdminCreate('admin@contoh.test', 'password-yang-panjang', 'password-yang-beda!')->assertFailed();

    expect(User::count())->toBe(0);
});

it('menolak email yang sudah terdaftar', function () {
    User::factory()->create(['email' => 'admin@contoh.test']);

    jalankanAdminCreate('admin@contoh.test', 'password-yang-panjang')->assertFailed();

    expect(User::count())->toBe(1);
});

it('tidak membuat user biasa menjadi admin lewat mass assignment', function () {
    $user = User::create([
        'name' => 'Penyusup',
        'email' => 'penyusup@contoh.test',
        'password' => 'password-yang-panjang',
        'is_admin' => true,
    ]);

    expect($user->fresh()?->is_admin)->toBeFalse();
});
