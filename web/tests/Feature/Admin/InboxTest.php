<?php

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

it('menampilkan pesan terbaru dulu dengan penanda belum dibaca', function () {
    ContactMessage::factory()->read()->create(['name' => 'Pengirim Lama', 'created_at' => Carbon::parse('2026-11-01')]);
    ContactMessage::factory()->create(['name' => 'Pengirim Baru', 'message' => 'Isi pesan yang cukup panjang untuk cuplikan.', 'created_at' => Carbon::parse('2026-12-01')]);

    $this->actingAs($this->admin)->get(route('admin.pesan.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Pengirim Baru', 'Isi pesan yang cukup panjang', 'Pengirim Lama'])
        ->assertSee('data-belum-dibaca', false)
        ->assertSeeText('Belum dibaca');
});

it('menampilkan pesan bila kotak masuk kosong', function () {
    $this->actingAs($this->admin)->get(route('admin.pesan.index'))->assertOk()->assertSeeText('Belum ada pesan.');
});

it('menampilkan jumlah belum dibaca di menu admin', function () {
    ContactMessage::factory()->count(3)->create();
    ContactMessage::factory()->read()->create();

    $this->actingAs($this->admin)->get(route('admin.dasbor'))
        ->assertSee('href="'.route('admin.pesan.index').'"', false)
        ->assertSee('data-jumlah-belum-dibaca>3<', false)
        ->assertSeeText('3 pesan belum dibaca');
});

it('tidak menampilkan lencana bila semua sudah dibaca', function () {
    ContactMessage::factory()->read()->create();

    $this->actingAs($this->admin)->get(route('admin.dasbor'))->assertDontSee('data-jumlah-belum-dibaca', false);
});

it('membuka detail dan otomatis menandai dibaca', function () {
    $pesan = ContactMessage::factory()->create(['name' => 'Budi', 'email' => 'budi@contoh.test', 'message' => "Baris satu\n<script>alert(1)</script>"]);

    $this->actingAs($this->admin)->get(route('admin.pesan.show', $pesan))
        ->assertOk()
        ->assertSeeText(['Budi', 'budi@contoh.test', 'Baris satu'])
        ->assertSee('href="mailto:budi@contoh.test"', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);

    expect($pesan->fresh()?->read_at)->not->toBeNull();
});

it('tidak mengubah waktu dibaca saat dibuka ulang', function () {
    $pesan = ContactMessage::factory()->create(['read_at' => Carbon::parse('2026-12-01 10:00')]);

    $this->actingAs($this->admin)->get(route('admin.pesan.show', $pesan));

    expect($pesan->fresh()?->read_at?->toDateTimeString())->toBe('2026-12-01 10:00:00');
});

it('menandai pesan belum dibaca dan dibaca lagi', function () {
    $pesan = ContactMessage::factory()->read()->create();

    $this->actingAs($this->admin)
        ->patch(route('admin.pesan.status', $pesan), ['dibaca' => '0'])
        ->assertRedirect(route('admin.pesan.index'))
        ->assertSessionHas('sukses');
    expect($pesan->fresh()?->read_at)->toBeNull();

    $this->actingAs($this->admin)->patch(route('admin.pesan.status', $pesan), ['dibaca' => '1'])->assertSessionHasNoErrors();
    expect($pesan->fresh()?->read_at)->not->toBeNull();
});

it('menolak nilai status yang tidak valid', function () {
    $pesan = ContactMessage::factory()->create();

    $this->actingAs($this->admin)->patch(route('admin.pesan.status', $pesan), ['dibaca' => 'mungkin'])->assertSessionHasErrors('dibaca');
});

it('menghapus pesan dengan konfirmasi di UI', function () {
    $pesan = ContactMessage::factory()->create();

    $this->actingAs($this->admin)->get(route('admin.pesan.show', $pesan))
        ->assertSee('data-konfirmasi="Hapus pesan ini? Tindakan tidak bisa dibatalkan."', false);

    $this->actingAs($this->admin)->delete(route('admin.pesan.destroy', $pesan))
        ->assertRedirect(route('admin.pesan.index'))
        ->assertSessionHas('sukses');

    expect(ContactMessage::query()->count())->toBe(0);
});

it('menolak tamu dan non-admin di semua aksi kotak masuk', function (string $method, string $route) {
    $pesan = ContactMessage::factory()->create();
    $url = route($route, $route === 'admin.pesan.index' ? [] : $pesan);
    $user = User::factory()->withTwoFactor()->create();

    $this->{$method}($url, ['dibaca' => '1'])->assertRedirect(route('login'));
    $this->actingAs($user)->{$method}($url, ['dibaca' => '1'])->assertForbidden();
    $this->withoutMiddleware(Authorize::class)
        ->actingAs($user)->{$method}($url, ['dibaca' => '1'])->assertForbidden();

    expect(ContactMessage::query()->count())->toBe(1)
        ->and($pesan->fresh()?->read_at)->toBeNull();
})->with([
    'index' => ['get', 'admin.pesan.index'],
    'show' => ['get', 'admin.pesan.show'],
    'status' => ['patch', 'admin.pesan.status'],
    'destroy' => ['delete', 'admin.pesan.destroy'],
]);

it('tidak menimpa waktu dibaca saat ditandai dibaca ulang', function () {
    $pesan = ContactMessage::factory()->create(['read_at' => Carbon::parse('2026-12-01 10:00')]);

    $this->actingAs($this->admin)->patch(route('admin.pesan.status', $pesan), ['dibaca' => '1']);

    expect($pesan->fresh()?->read_at?->toDateTimeString())->toBe('2026-12-01 10:00:00');
});
