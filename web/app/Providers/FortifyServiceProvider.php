<?php

namespace App\Providers;

use App\Actions\Fortify\UpdateUserPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::loginView(fn (): View => view('auth.login'));
        Fortify::twoFactorChallengeView(fn (): View => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn (): View => view('auth.confirm-password'));

        // 5 percobaan per menit per kombinasi email + IP.
        RateLimiter::for('login', function (Request $request): Limit {
            $kunci = Str::transliterate(Str::lower((string) $request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($kunci);
        });

        // 5 percobaan kode 2FA per menit per sesi login yang tertunda.
        RateLimiter::for('two-factor', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->session()->get('login.id').'|'.$request->ip());
        });
    }
}
