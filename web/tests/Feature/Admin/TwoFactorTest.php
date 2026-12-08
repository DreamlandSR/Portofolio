<?php

use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

function kodeTotp(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp(decrypt((string) $user->fresh()?->two_factor_secret));
}

function loginSampaiTantangan(User $user): void
{
    test()->post(route('login'), ['email' => $user->email, 'password' => 'password-yang-panjang'])
        ->assertRedirect(route('two-factor.login'));
    test()->assertGuest();
}

describe('tantangan saat login', function () {
    beforeEach(function () {
        $this->admin = User::factory()->admin()->withTwoFactor()->create(['password' => 'password-yang-panjang']);
    });

    it('meminta kode 2FA sebelum admin dianggap login', function () {
        loginSampaiTantangan($this->admin);

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('autocomplete="one-time-code"', false);
    });

    it('menerima kode TOTP yang benar', function () {
        loginSampaiTantangan($this->admin);

        $this->post(route('two-factor.login'), ['code' => kodeTotp($this->admin)])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($this->admin);
    });

    it('menolak kode TOTP yang salah', function () {
        loginSampaiTantangan($this->admin);

        $this->post(route('two-factor.login'), ['code' => '000000'])
            ->assertSessionHasErrors(['code' => 'Kode autentikasi tidak valid.']);

        $this->assertGuest();
    });

    it('menerima kode pemulihan sekali pakai', function () {
        $kode = $this->admin->recoveryCodes()[0];
        loginSampaiTantangan($this->admin);

        $this->post(route('two-factor.login'), ['recovery_code' => $kode])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($this->admin);
        expect($this->admin->fresh()?->recoveryCodes())->not->toContain($kode);
    });

    it('membatasi 5 percobaan kode per menit', function () {
        loginSampaiTantangan($this->admin);

        foreach (range(1, 5) as $percobaan) {
            $this->post(route('two-factor.login'), ['code' => '000000']);
        }

        $this->post(route('two-factor.login'), ['code' => kodeTotp($this->admin)])->assertStatus(429);
        $this->assertGuest();
    });
});

describe('aktivasi di halaman Keamanan', function () {
    beforeEach(function () {
        $this->admin = User::factory()->admin()->create();
    });

    it('meminta konfirmasi password sebelum menampilkan tombol aktivasi', function () {
        $this->actingAs($this->admin)->get(route('admin.keamanan'))
            ->assertOk()
            ->assertSee('href="'.route('password.confirm').'"', false)
            ->assertDontSee('action="'.route('two-factor.enable').'"', false);

        $this->actingAs($this->admin)->post(route('two-factor.enable'))
            ->assertRedirect(route('password.confirm'));
    });

    it('kembali ke halaman Keamanan setelah konfirmasi password', function () {
        $this->actingAs($this->admin)->get(route('admin.keamanan'));

        $this->actingAs($this->admin)
            ->post(route('password.confirm'), ['password' => 'password'])
            ->assertRedirect(route('admin.keamanan'));
    });

    it('mengaktifkan 2FA dengan QR lalu konfirmasi kode', function () {
        $sesi = ['auth.password_confirmed_at' => time()];

        $this->actingAs($this->admin)->withSession($sesi)
            ->post(route('two-factor.enable'))
            ->assertRedirect();

        expect($this->admin->fresh()?->two_factor_secret)->not->toBeNull();
        expect($this->admin->fresh()?->hasConfirmedTwoFactor())->toBeFalse();

        $halaman = $this->actingAs($this->admin)->withSession($sesi)->get(route('admin.keamanan'));
        $halaman->assertOk()->assertSee('<svg', false)->assertSeeText('Konfirmasi dan aktifkan');

        // QR dirender inline; atribut style akan diblokir CSP (style-src tanpa unsafe-inline).
        preg_match('/<svg.*<\/svg>/s', (string) $halaman->getContent(), $svg);
        expect($svg[0] ?? '')->not->toContain('style=');

        $this->actingAs($this->admin)->withSession($sesi)
            ->post(route('two-factor.confirm'), ['code' => kodeTotp($this->admin)])
            ->assertSessionHasNoErrors();

        expect($this->admin->fresh()?->hasConfirmedTwoFactor())->toBeTrue();
        $this->actingAs($this->admin->fresh())->get('/admin')->assertOk();
    });

    it('menolak kode konfirmasi yang salah', function () {
        $sesi = ['auth.password_confirmed_at' => time()];
        $this->actingAs($this->admin)->withSession($sesi)->post(route('two-factor.enable'));

        $this->actingAs($this->admin)->withSession($sesi)
            ->post(route('two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', ['code']);

        expect($this->admin->fresh()?->hasConfirmedTwoFactor())->toBeFalse();
    });
});

describe('kode pemulihan', function () {
    it('meminta konfirmasi password sebelum menampilkan kode pemulihan', function () {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        $this->actingAs($admin)->get(route('admin.keamanan.kode-pemulihan'))
            ->assertRedirect(route('password.confirm'));

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('admin.keamanan.kode-pemulihan'))
            ->assertOk()
            ->assertSeeText($admin->recoveryCodes()[0]);
    });
});
