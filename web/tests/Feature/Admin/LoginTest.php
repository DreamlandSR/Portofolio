<?php

use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create([
        'email' => 'admin@contoh.test',
        'password' => 'password-yang-panjang',
    ]);
});

it('menampilkan halaman login', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('action="'.route('login').'"', false)
        ->assertSee('autocomplete="current-password"', false);
});

it('login dengan kredensial benar dan meregenerasi session', function () {
    $sessionLama = session()->getId();

    $this->post(route('login'), ['email' => 'admin@contoh.test', 'password' => 'password-yang-panjang'])
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($this->admin);
    expect(session()->getId())->not->toBe($sessionLama);
});

it('menerima email dengan huruf besar', function () {
    $this->post(route('login'), ['email' => 'ADMIN@contoh.test', 'password' => 'password-yang-panjang']);

    $this->assertAuthenticatedAs($this->admin);
});

it('memberi pesan generik yang sama untuk password salah dan email tidak terdaftar', function () {
    $this->from(route('login'))
        ->post(route('login'), ['email' => 'admin@contoh.test', 'password' => 'salah-sama-sekali'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

    $this->from(route('login'))
        ->post(route('login'), ['email' => 'tidak-ada@contoh.test', 'password' => 'salah-sama-sekali'])
        ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

    $this->assertGuest();
});

it('membatasi 5 percobaan login per menit', function () {
    foreach (range(1, 5) as $percobaan) {
        $this->post(route('login'), ['email' => 'admin@contoh.test', 'password' => 'salah-sama-sekali']);
    }

    $this->post(route('login'), ['email' => 'admin@contoh.test', 'password' => 'password-yang-panjang'])
        ->assertStatus(429)
        ->assertSeeText('Terlalu banyak permintaan');

    $this->assertGuest();
});

it('logout menghapus sesi dan kembali ke halaman login', function () {
    $this->actingAs($this->admin)
        ->post(route('logout'))
        ->assertRedirect('/admin/login');

    $this->assertGuest();
});
