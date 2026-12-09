<?php

use App\Http\Controllers\Public\CvController;
use App\Http\Controllers\Public\ProjectController;
use Illuminate\Support\Facades\Route;

// Beranda sementara (placeholder); diganti halaman lengkap di T-11.
Route::view('/', 'public.home')->name('beranda');

Route::view('/kebijakan-privasi', 'public.privacy')->name('privasi');

Route::get('/cv/unduh', CvController::class)
    ->middleware('throttle:30,1')
    ->name('cv.unduh');

Route::get('/proyek', [ProjectController::class, 'index'])->name('proyek.index');
Route::get('/proyek/{project:slug}', [ProjectController::class, 'show'])->name('proyek.show');
