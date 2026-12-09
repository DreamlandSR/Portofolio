<?php

use App\Models\ContactMessage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;

it('menghapus pesan berumur lebih dari 12 bulan dan menyisakan yang lebih baru', function () {
    Carbon::setTestNow('2026-12-12 03:00:00');
    $lama = ContactMessage::factory()->create(['created_at' => now()->subMonths(12)->subDay()]);
    $batas = ContactMessage::factory()->create(['created_at' => now()->subMonths(12)->addDay()]);
    $baru = ContactMessage::factory()->create();

    $this->artisan('model:prune', ['--model' => [ContactMessage::class]])->assertSuccessful();

    expect(ContactMessage::query()->pluck('id')->sort()->values()->all())->toBe([$batas->id, $baru->id])
        ->and(ContactMessage::query()->find($lama->id))->toBeNull();
    Carbon::setTestNow();
});

it('menjadwalkan model:prune setiap hari', function () {
    $tugas = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains((string) $e->command, 'model:prune'));

    expect($tugas)->not->toBeNull()
        ->and($tugas->expression)->toBe('0 3 * * *');
});
