<?php

namespace App\Providers;

use App\Models\User;
use App\Services\ServiceClient;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ServiceClient::class, fn (): ServiceClient => ServiceClient::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dipakai oleh admin:create dan penggantian password (Fortify).
        Password::defaults(fn (): Password => Password::min(12)->max(128));

        // Satu-satunya peran yang memiliki akses panel admin (docs/ARSITEKTUR.md §8).
        Gate::define('admin', fn (User $user): bool => (bool) $user->is_admin);
    }
}
