<?php

use App\Http\Middleware\NoIndex;
use Laravel\Fortify\Features;

/*
|--------------------------------------------------------------------------
| Fortify (auth admin)
|--------------------------------------------------------------------------
|
| Hanya satu admin; tanpa registrasi, reset password via email, verifikasi
| email, update profil, maupun passkey (lihat docs/ARSITEKTUR.md K-02 & §8).
| Semua route Fortify berada di bawah prefix /admin dan tidak diindeks.
|
*/

return [

    'guard' => 'web',

    'middleware' => ['web', NoIndex::class],

    'auth_middleware' => 'auth',

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    'lowercase_usernames' => true,

    'home' => '/admin',

    'prefix' => 'admin',

    'domain' => null,

    'views' => true,

    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
    ],

    'redirects' => [
        'login' => '/admin',
        'logout' => '/admin/login',
        'password-confirmation' => null,
    ],

    'features' => [
        Features::updatePasswords(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],

];
