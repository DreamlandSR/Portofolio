<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::factory()->admin()->withTwoFactor()->create(['password' => 'password-lama-panjang']);
});

it('mengganti password bila password lama benar', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.keamanan'))
        ->put(route('user-password.update'), [
            'current_password' => 'password-lama-panjang',
            'password' => 'password-baru-panjang',
            'password_confirmation' => 'password-baru-panjang',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.keamanan'));

    expect(Hash::check('password-baru-panjang', (string) $this->admin->fresh()?->password))->toBeTrue();

    $this->actingAs($this->admin)->get(route('admin.keamanan'))->assertSeeText('Password berhasil diganti.');
});

it('menolak bila password lama salah', function () {
    $this->actingAs($this->admin)
        ->put(route('user-password.update'), [
            'current_password' => 'bukan-password-lama',
            'password' => 'password-baru-panjang',
            'password_confirmation' => 'password-baru-panjang',
        ])
        ->assertSessionHasErrorsIn('updatePassword', ['current_password']);

    expect(Hash::check('password-lama-panjang', (string) $this->admin->fresh()?->password))->toBeTrue();
});

it('menolak password baru kurang dari 12 karakter', function () {
    $this->actingAs($this->admin)
        ->put(route('user-password.update'), [
            'current_password' => 'password-lama-panjang',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])
        ->assertSessionHasErrorsIn('updatePassword', ['password']);
});
