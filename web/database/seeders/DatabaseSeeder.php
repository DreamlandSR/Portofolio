<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Data dummy untuk pengembangan lokal saja. Di staging/produksi admin dibuat
     * dengan `php artisan admin:create`.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command->warn('Seeder dummy hanya berjalan di APP_ENV=local.');

            return;
        }

        User::factory()->admin()->create([
            'name' => 'Admin Lokal',
            'email' => 'admin@contoh.test',
            'password' => 'password-lokal-123',
        ]);

        $this->command->info('Admin lokal: admin@contoh.test / password-lokal-123 (aktifkan 2FA saat login pertama).');
    }
}
