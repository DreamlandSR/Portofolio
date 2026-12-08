<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class SecurityController extends Controller
{
    /**
     * Ganti password & kelola 2FA. Aksi POST/PUT/DELETE ditangani route Fortify.
     */
    public function show(Request $request): View
    {
        Gate::authorize('admin');

        /** @var User $user */
        $user = $request->user();

        $menungguKonfirmasi = $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null;

        // Route 2FA Fortify (POST/DELETE) memakai middleware password.confirm. Bila password belum
        // dikonfirmasi, tombol aksi diganti tautan ke halaman konfirmasi yang kembali ke sini;
        // tanpa ini, redirect "intended" akan mengarah ke URL POST lewat GET (405).
        $passwordTerkonfirmasi = $this->passwordBaruDikonfirmasi($request);
        if (! $passwordTerkonfirmasi) {
            redirect()->setIntendedUrl(route('admin.keamanan'));
        }

        return view('admin.security', [
            'user' => $user,
            'menungguKonfirmasi' => $menungguKonfirmasi,
            'passwordTerkonfirmasi' => $passwordTerkonfirmasi,
            // Kode pemulihan langsung ditampilkan sekali setelah 2FA dikonfirmasi atau diregenerasi.
            'kodePemulihan' => in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true)
                ? $user->recoveryCodes()
                : [],
        ]);
    }

    /**
     * Sama dengan pemeriksaan middleware `password.confirm` (RequirePassword).
     */
    private function passwordBaruDikonfirmasi(Request $request): bool
    {
        $terakhir = (int) $request->session()->get('auth.password_confirmed_at', 0);

        return now()->unix() - $terakhir < (int) config('auth.password_timeout', 10800);
    }

    /**
     * Menampilkan kode pemulihan (butuh konfirmasi password, lihat routes/admin.php).
     */
    public function recoveryCodes(Request $request): View
    {
        Gate::authorize('admin');

        /** @var User $user */
        $user = $request->user();

        abort_unless($user->hasConfirmedTwoFactor(), 404);

        return view('admin.recovery-codes', ['kodePemulihan' => $user->recoveryCodes()]);
    }
}
