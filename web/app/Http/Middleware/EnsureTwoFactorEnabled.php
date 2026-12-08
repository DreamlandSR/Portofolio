<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 2FA wajib untuk admin: sebelum 2FA terkonfirmasi, admin hanya boleh membuka
 * halaman Keamanan (dan route Fortify untuk mengaktifkannya, yang berada di luar grup ini).
 */
final class EnsureTwoFactorEnabled
{
    /**
     * Route di dalam grup admin yang tetap boleh diakses sebelum 2FA aktif.
     *
     * @var list<string>
     */
    private const ROUTE_DIIZINKAN = ['admin.keamanan'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->hasConfirmedTwoFactor() && ! $request->routeIs(...self::ROUTE_DIIZINKAN)) {
            return redirect()
                ->route('admin.keamanan')
                ->with('peringatan', 'Aktifkan verifikasi dua langkah terlebih dahulu sebelum memakai panel admin.');
        }

        return $next($request);
    }
}
