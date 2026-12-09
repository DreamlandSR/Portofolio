<?php

use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\CvController;
use App\Http\Controllers\Public\FeedController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ProjectController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Middleware\RecordPageView;
use Illuminate\Support\Facades\Route;

// Halaman publik: kunjungan dicatat oleh RecordPageView (hanya GET 200 HTML).
Route::middleware(RecordPageView::class)->group(function (): void {
    Route::get('/', HomeController::class)->name('beranda');
    Route::get('/tentang', AboutController::class)->name('tentang');

    Route::view('/kebijakan-privasi', 'public.privacy')->name('privasi');

    Route::get('/cv/unduh', CvController::class)
        ->middleware('throttle:30,1')
        ->name('cv.unduh');

    Route::get('/kontak', [ContactController::class, 'show'])->name('kontak');
    Route::post('/kontak', [ContactController::class, 'store'])
        ->middleware('throttle:contact')
        ->name('kontak.kirim');

    Route::get('/proyek', [ProjectController::class, 'index'])->name('proyek.index');
    Route::get('/proyek/{project:slug}', [ProjectController::class, 'show'])->name('proyek.show');

    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/kategori/{category:slug}', [BlogController::class, 'category'])->name('blog.kategori');
    Route::get('/blog/tag/{tag:slug}', [BlogController::class, 'tag'])->name('blog.tag');
    // Sebelum /blog/{slug} agar "rss" tidak dianggap slug artikel (slug "rss" juga ditolak di PostRequest).
    Route::view('/blog/rss', 'public.blog.rss')->name('blog.rss');
    Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');
    Route::get('/feed', FeedController::class)->name('feed');
});

// Untuk mesin pencari: tidak dicatat sebagai kunjungan.
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
