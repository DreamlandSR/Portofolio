<?php

use Illuminate\Support\Facades\Route;

// Beranda sementara (placeholder); diganti halaman lengkap di T-11.
Route::view('/', 'public.home')->name('beranda');

Route::view('/kebijakan-privasi', 'public.privacy')->name('privasi');
