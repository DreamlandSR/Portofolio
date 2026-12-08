<?php

namespace Database\Seeders;

use App\Enums\SkillGroup;
use App\Models\Profile;
use App\Models\Skill;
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

        Profile::factory()->create();

        collect([
            ['Pengujian manual', SkillGroup::Testing, 5, true],
            ['Pengujian API', SkillGroup::Testing, 4, true],
            ['Otomasi UI', SkillGroup::Testing, 3, false],
            ['Postman', SkillGroup::Tools, 4, true],
            ['Jira', SkillGroup::Tools, 4, false],
            ['SQL', SkillGroup::Bahasa, 3, false],
            ['Jaringan dasar', SkillGroup::Infrastruktur, 3, true],
            ['Troubleshooting perangkat', SkillGroup::Infrastruktur, 4, false],
        ])->each(fn (array $k, int $i) => Skill::factory()->create([
            'name' => $k[0],
            'slug' => str($k[0])->slug()->toString(),
            'group' => $k[1],
            'level' => $k[2],
            'is_primary' => $k[3],
            'sort_order' => $i * 10,
        ]));

        $this->command->info('Admin lokal: admin@contoh.test / password-lokal-123 (aktifkan 2FA saat login pertama).');
    }
}
