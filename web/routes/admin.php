<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SecurityController;
use Illuminate\Support\Facades\Route;

/*
| Route panel admin. Prefix `/admin`, nama `admin.*`, dan middleware
| web + noindex + auth + can:admin + 2FA wajib dipasang di bootstrap/app.php.
*/

Route::get('/', DashboardController::class)->name('dasbor');

Route::get('/keamanan', [SecurityController::class, 'show'])->name('keamanan');
Route::get('/keamanan/kode-pemulihan', [SecurityController::class, 'recoveryCodes'])
    ->middleware('password.confirm')
    ->name('keamanan.kode-pemulihan');
