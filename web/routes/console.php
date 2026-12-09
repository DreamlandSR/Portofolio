<?php

use App\Models\ContactMessage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Retensi data (docs/ARSITEKTUR.md K-12): pesan kontak > 12 bulan dihapus setiap hari.
Schedule::command('model:prune', ['--model' => [ContactMessage::class]])
    ->dailyAt('03:00')
    ->withoutOverlapping();
