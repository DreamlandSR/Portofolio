<?php

namespace App\Providers;

use App\Models\Post;
use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use App\Services\ServiceClient;
use Illuminate\Database\Eloquent\Relations\Relation;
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

        // Nama pendek & stabil di kolom `*_type` (tidak bergantung nama kelas).
        Relation::enforceMorphMap([
            'profile' => Profile::class,
            'post' => Post::class,
            'project' => Project::class,
            'user' => User::class,
        ]);
    }
}
