<?php

namespace App\Providers;

use App\Http\Controllers\Public\ContactController;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use App\Services\ServiceClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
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

        // Form kontak: 3 pesan diterima per 10 menit per IP (salah isi tidak dihitung),
        // ditambah batas kasar 20 POST per 10 menit untuk bot yang terus mengirim data rusak.
        RateLimiter::for('contact', fn (Request $request): array => [
            Limit::perMinutes(10, 3)
                ->by('kontak-diterima:'.$request->ip())
                ->after(fn (): bool => $request->attributes->get(ContactController::DITERIMA) === true),
            Limit::perMinutes(10, 20)->by('kontak-semua:'.$request->ip()),
        ]);

        // Mailer `log` menulis isi email (data pribadi pengirim) ke file log: dilarang di produksi.
        if ($this->app->isProduction() && config('mail.default') === 'log') {
            Log::warning('MAIL_MAILER=log di produksi: email notifikasi akan tertulis ke log. Gunakan resend atau smtp.');
        }

        // Jumlah pesan belum dibaca untuk lencana menu admin.
        View::composer('components.layouts.admin', function (\Illuminate\View\View $view): void {
            $view->with('pesanBelumDibaca', ContactMessage::query()->whereNull('read_at')->count());
        });

        // Nama pendek & stabil di kolom `*_type` (tidak bergantung nama kelas).
        Relation::enforceMorphMap([
            'profile' => Profile::class,
            'post' => Post::class,
            'project' => Project::class,
            'user' => User::class,
        ]);
    }
}
