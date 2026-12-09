<?php

use App\Models\ContactMessage;
use App\Notifications\NewContactMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

function kirimPesanKontak(): void
{
    test()->post(route('kontak.kirim'), [
        'name' => 'Budi Pengunjung',
        'email' => 'budi.pengunjung@contoh.test',
        'message' => 'Halo, saya ingin berdiskusi tentang proyek pengujian.',
        'website' => '',
    ])->assertSessionHasNoErrors();
}

beforeEach(function () {
    config(['portofolio.admin_notify_email' => 'admin@contoh.test']);
});

it('mengirim notifikasi ke ADMIN_NOTIFY_EMAIL lewat antrean saat pesan masuk', function () {
    Notification::fake();

    kirimPesanKontak();

    $pesan = ContactMessage::query()->sole();
    Notification::assertSentOnDemand(NewContactMessage::class, function (NewContactMessage $n, array $channels, AnonymousNotifiable $tujuan) use ($pesan) {
        return $tujuan->routes['mail'] === 'admin@contoh.test'
            && $channels === ['mail']
            && $n->pesan->is($pesan);
    });
    expect(new NewContactMessage($pesan))->toBeInstanceOf(ShouldQueue::class);
});

it('tidak mengirim notifikasi untuk kiriman honeypot', function () {
    Notification::fake();

    $this->post(route('kontak.kirim'), ['name' => 'Bot', 'email' => 'bot@contoh.test', 'message' => 'Spam spam spam spam.', 'website' => 'x']);

    Notification::assertNothingSent();
});

it('tetap menyimpan pesan tanpa notifikasi bila ADMIN_NOTIFY_EMAIL kosong', function () {
    config(['portofolio.admin_notify_email' => null]);
    Notification::fake();

    kirimPesanKontak();

    expect(ContactMessage::query()->count())->toBe(1);
    Notification::assertNothingSent();
});

it('berisi nama pengirim, cuplikan, dan tautan ke panel; tanpa email pengirim di subjek', function () {
    $pesan = ContactMessage::factory()->create(['name' => 'Budi', 'message' => str_repeat('Isi pesan panjang. ', 30)]);

    $email = (new NewContactMessage($pesan))->toMail(new AnonymousNotifiable);
    $html = (string) $email->render();

    expect($email->subject)->toBe('Pesan baru dari Budi')
        ->and($email->subject)->not->toContain('@')
        ->and($email->actionUrl)->toBe(route('admin.pesan.show', $pesan))
        ->and($html)->toContain('Isi pesan panjang.')
        ->and(mb_strlen(implode(' ', $email->introLines)))->toBeLessThan(400);
});

it('menyimpan pesan walau pengiriman email gagal, dan mencatat galat tanpa data pribadi', function () {
    config(['queue.default' => 'sync', 'mail.default' => 'gagal']);
    config(['mail.mailers.gagal' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]]);
    $log = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$log) {
        $log[] = $e->level.' '.$e->message.' '.json_encode($e->context);
    });

    kirimPesanKontak();

    expect(ContactMessage::query()->count())->toBe(1);
    $semua = implode("\n", $log);
    expect($semua)->toContain('Notifikasi pesan kontak gagal')
        ->and($semua)->not->toContain('Budi')
        ->and($semua)->not->toContain('budi.pengunjung')
        ->and($semua)->not->toContain('berdiskusi');
});

it('tidak menyimpan data pribadi di payload antrean', function () {
    config(['queue.default' => 'database']);

    kirimPesanKontak();

    $payload = (string) DB::table('jobs')->value('payload');
    $mentah = DB::table('contact_messages')->first();

    // Bukan hanya teks asli: ciphertext pun tidak boleh ikut (yang diserialisasi hanya ID model).
    expect($payload)->not->toBe('')
        ->and($payload)->not->toContain((string) $mentah->name)
        ->and($payload)->not->toContain((string) $mentah->message)
        ->and($payload)->not->toContain('Budi')
        ->and($payload)->not->toContain('budi.pengunjung')
        ->and($payload)->not->toContain('berdiskusi');
});

it('tetap menyimpan pesan dan menjawab sukses bila antrean gagal saat dispatch', function () {
    config(['queue.default' => 'tidak-ada']);

    $this->from(route('kontak'))->post(route('kontak.kirim'), [
        'name' => 'Budi Pengunjung',
        'email' => 'budi.pengunjung@contoh.test',
        'message' => 'Halo, saya ingin berdiskusi tentang proyek pengujian.',
        'website' => '',
    ])->assertRedirect(route('kontak'))->assertSessionHas('terkirim', true);

    expect(ContactMessage::query()->count())->toBe(1);
});
