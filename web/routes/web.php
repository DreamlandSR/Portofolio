<?php

use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\CvController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('beranda');
Route::get('/tentang', AboutController::class)->name('tentang');

Route::view('/kebijakan-privasi', 'public.privacy')->name('privasi');

Route::get('/cv/unduh', CvController::class)
    ->middleware('throttle:30,1')
    ->name('cv.unduh');

Route::get('/proyek', [ProjectController::class, 'index'])->name('proyek.index');
Route::get('/proyek/{project:slug}', [ProjectController::class, 'show'])->name('proyek.show');
