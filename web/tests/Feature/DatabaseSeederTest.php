<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('tidak membuat akun dummy di luar lingkungan lokal', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(0);
});

it('membuat admin dummy di lingkungan lokal', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->seed(DatabaseSeeder::class);

    expect(User::firstWhere('email', 'admin@contoh.test')?->is_admin)->toBeTrue();
});
