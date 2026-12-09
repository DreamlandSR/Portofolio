<?php

namespace Database\Seeders;

use App\Enums\ProjectType;
use App\Enums\SkillGroup;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Post;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use App\Models\Tag;
use App\Models\User;
use App\Services\MarkdownRenderer;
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

        Experience::factory()->ongoing()->create([
            'position' => 'QA Engineer',
            'started_on' => '2023-02-01',
            'description_md' => "Menguji fitur web dan API.\n\n- Menyusun kasus uji\n- Regresi sebelum rilis",
            'description_html' => app(MarkdownRenderer::class)->render("Menguji fitur web dan API.\n\n- Menyusun kasus uji\n- Regresi sebelum rilis"),
        ]);
        Experience::factory()->create(['position' => 'IT Support', 'started_on' => '2020-03-01', 'ended_on' => '2022-12-31']);
        Education::factory()->create(['degree' => 'S1 Sistem Informasi', 'start_year' => 2016, 'end_year' => 2020]);

        Project::factory()->published()->featured()->create([
            'title' => 'Otomasi Uji API Pembayaran',
            'slug' => 'otomasi-uji-api-pembayaran',
            'type' => ProjectType::OtomasiTest,
        ])->skills()->attach(Skill::query()->where('slug', 'postman')->pluck('id'));
        Project::factory()->create(['title' => 'Migrasi Helpdesk', 'slug' => 'migrasi-helpdesk', 'type' => ProjectType::ItSupport]);

        $kategori = Category::factory()->create(['name' => 'Pengujian', 'slug' => 'pengujian']);
        $tag = Tag::factory()->create(['name' => 'API', 'slug' => 'api']);
        $isi = "## Mengapa penting\n\nKasus uji yang **jelas** memudahkan regresi.\n\n```php\n\$hasil = \$api->get('/health'); // harus 200\n```";
        $markdown = app(MarkdownRenderer::class);
        Post::factory()->for($kategori)->published()->create([
            'title' => 'Menulis Kasus Uji yang Baik',
            'slug' => 'menulis-kasus-uji-yang-baik',
            'body_md' => $isi,
            'body_html' => $markdown->render($isi),
            'reading_minutes' => $markdown->readingMinutes($isi),
        ])->tags()->attach($tag);
        Post::factory()->for($kategori)->create(['title' => 'Draf Catatan Regresi', 'slug' => 'draf-catatan-regresi']);

        ContactMessage::factory()->count(2)->create();
        ContactMessage::factory()->read()->create();

        $this->command->info('Admin lokal: admin@contoh.test / password-lokal-123 (aktifkan 2FA saat login pertama).');
    }
}
