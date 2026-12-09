<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CvController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EducationController;
use App\Http\Controllers\Admin\ExperienceController;
use App\Http\Controllers\Admin\MarkdownPreviewController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ProjectImageController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\TagController;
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

Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');

Route::resource('keahlian', SkillController::class)
    ->except('show')
    ->parameters(['keahlian' => 'skill']);

Route::resource('pengalaman', ExperienceController::class)
    ->except('show')
    ->parameters(['pengalaman' => 'experience']);

Route::resource('pendidikan', EducationController::class)
    ->except('show')
    ->parameters(['pendidikan' => 'education']);

Route::get('/cv', [CvController::class, 'index'])->name('cv.index');
Route::post('/cv', [CvController::class, 'store'])->name('cv.store');
Route::patch('/cv/{cvFile}', [CvController::class, 'activate'])->name('cv.activate');
Route::delete('/cv/{cvFile}', [CvController::class, 'destroy'])->name('cv.destroy');

Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

Route::resource('proyek', ProjectController::class)
    ->except('show')
    ->parameters(['proyek' => 'project']);
Route::post('/proyek/{project}/gambar', [ProjectImageController::class, 'store'])->name('proyek.gambar.store');
Route::patch('/proyek/{project}/gambar', [ProjectImageController::class, 'update'])->name('proyek.gambar.update');

Route::resource('artikel', PostController::class)
    ->except('show')
    ->parameters(['artikel' => 'post']);
Route::resource('kategori', CategoryController::class)
    ->except('show')
    ->parameters(['kategori' => 'category']);
Route::resource('tag', TagController::class)
    ->except('show');
Route::post('/markdown/pratinjau', MarkdownPreviewController::class)
    ->middleware('throttle:30,1')
    ->name('markdown.pratinjau');

Route::get('/pesan', [MessageController::class, 'index'])->name('pesan.index');
Route::get('/pesan/{message}', [MessageController::class, 'show'])->name('pesan.show');
Route::patch('/pesan/{message}/status', [MessageController::class, 'updateStatus'])->name('pesan.status');
Route::delete('/pesan/{message}', [MessageController::class, 'destroy'])->name('pesan.destroy');
