<?php

use App\Enums\MediaCollection;
use App\Enums\ProjectType;
use App\Models\Media;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Support\Facades\DB;

/**
 * Baris media sampul tanpa file fisik (halaman hanya butuh URL & ukuran).
 */
function sampul(Project $proyek, string $alt = 'Sampul', int $urutan = 1, bool $sampul = true): Media
{
    $media = new Media([
        'collection' => MediaCollection::Screenshots,
        'path' => "media/{$proyek->id}-{$urutan}.webp",
        'thumb_path' => "media/{$proyek->id}-{$urutan}-thumb.webp",
        'width' => 1600,
        'height' => 900,
        'size_bytes' => 1000,
        'alt' => $alt,
        'is_cover' => $sampul,
        'sort_order' => $urutan,
    ]);
    $media->mediable()->associate($proyek)->save();

    return $media;
}

describe('daftar proyek', function () {
    it('hanya menampilkan proyek terbit dengan thumbnail, judul, ringkasan, jenis, dan teknologi', function () {
        $postman = Skill::factory()->create(['name' => 'Postman']);
        $terbit = Project::factory()->published()->create([
            'title' => 'Proyek Terbit', 'summary' => 'Ringkasan terbit.', 'type' => ProjectType::ManualTest,
        ]);
        $terbit->skills()->attach($postman);
        $cover = sampul($terbit, 'Dasbor uji');
        Project::factory()->create(['title' => 'Proyek Draf Rahasia']);

        $this->get(route('proyek.index'))
            ->assertOk()
            ->assertSeeText(['Proyek Terbit', 'Ringkasan terbit.', ProjectType::ManualTest->label(), 'Postman'])
            ->assertDontSeeText('Proyek Draf Rahasia')
            ->assertSee('src="'.$cover->thumbUrl().'"', false)
            ->assertSee('alt="Dasbor uji"', false)
            ->assertSee('href="'.route('proyek.show', $terbit).'"', false);
    });

    it('menampilkan kartu tanpa gambar bila proyek belum punya sampul', function () {
        Project::factory()->published()->create(['title' => 'Tanpa Gambar']);

        $this->get(route('proyek.index'))->assertOk()->assertSeeText('Tanpa Gambar')->assertDontSee('<img', false);
    });

    it('menampilkan pesan bila tidak ada proyek', function () {
        $this->get(route('proyek.index'))->assertOk()->assertSeeText('Tidak ada proyek');
    });

    it('memaginasi 12 proyek per halaman dan mempertahankan filter di tautan halaman', function () {
        Project::factory()->published()->count(13)->create(['type' => ProjectType::ItSupport]);

        $halaman1 = $this->get(route('proyek.index', ['jenis' => 'it_support']));
        $halaman1->assertOk();
        expect(substr_count((string) $halaman1->getContent(), 'data-kartu-proyek'))->toBe(12);
        $halaman1->assertSee('jenis=it_support&amp;page=2', false);

        $halaman2 = $this->get(route('proyek.index', ['jenis' => 'it_support', 'page' => 2]));
        expect(substr_count((string) $halaman2->getContent(), 'data-kartu-proyek'))->toBe(1);
    });

    it('memakai canonical halaman tanpa filter dan noindex untuk hasil filter', function () {
        Project::factory()->published()->create(['type' => ProjectType::ItSupport]);

        $this->get(route('proyek.index'))
            ->assertSee('<link rel="canonical" href="'.route('proyek.index').'">', false)
            ->assertDontSee('noindex', false);

        $this->get(route('proyek.index', ['jenis' => 'it_support']))
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    });

    it('mencegah N+1: jumlah query tetap walau jumlah proyek bertambah', function () {
        $teknologi = Skill::factory()->count(3)->create();
        $hitung = function (int $jumlah) use ($teknologi): int {
            Project::query()->delete();
            Project::factory()->published()->count($jumlah)->create()->each(function (Project $p) use ($teknologi) {
                $p->skills()->attach($teknologi);
                sampul($p);
            });

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('proyek.index'))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        expect($hitung(12))->toBe($hitung(2));
    });
});

describe('filter proyek', function () {
    beforeEach(function () {
        $this->postman = Skill::factory()->create(['name' => 'Postman', 'slug' => 'postman']);
        $this->selenium = Skill::factory()->create(['name' => 'Selenium', 'slug' => 'selenium']);
        $this->jaringan = Skill::factory()->create(['name' => 'Jaringan', 'slug' => 'jaringan']);

        $this->apiManual = Project::factory()->published()->create(['title' => 'API Manual', 'type' => ProjectType::ManualTest]);
        $this->apiManual->skills()->attach($this->postman);
        $this->uiOtomasi = Project::factory()->published()->create(['title' => 'UI Otomasi', 'type' => ProjectType::OtomasiTest]);
        $this->uiOtomasi->skills()->attach([$this->selenium->id, $this->postman->id]);
        $this->helpdesk = Project::factory()->published()->create(['title' => 'Helpdesk', 'type' => ProjectType::ItSupport]);
        $this->helpdesk->skills()->attach($this->jaringan);
    });

    it('memfilter berdasarkan jenis', function () {
        $this->get(route('proyek.index', ['jenis' => 'otomasi_test']))
            ->assertSeeText('UI Otomasi')
            ->assertDontSeeText(['API Manual', 'Helpdesk']);
    });

    it('memfilter teknologi: salah satu teknologi terpilih cocok', function () {
        $this->get(route('proyek.index', ['teknologi' => ['selenium', 'jaringan']]))
            ->assertSeeText(['UI Otomasi', 'Helpdesk'])
            ->assertDontSeeText('API Manual');
    });

    it('menggabungkan jenis DAN teknologi', function () {
        $this->get(route('proyek.index', ['jenis' => 'manual_test', 'teknologi' => ['postman']]))
            ->assertSeeText('API Manual')
            ->assertDontSeeText(['UI Otomasi', 'Helpdesk']);
    });

    it('menampilkan hasil kosong dengan pesan bila kombinasi tidak cocok', function () {
        $this->get(route('proyek.index', ['jenis' => 'it_support', 'teknologi' => ['selenium']]))
            ->assertOk()
            ->assertSeeText('Tidak ada proyek');
    });

    it('mengabaikan nilai filter yang tidak valid', function (array $query) {
        $this->get(route('proyek.index', $query))
            ->assertOk()
            ->assertSeeText(['API Manual', 'UI Otomasi', 'Helpdesk']);
    })->with([
        'jenis tidak dikenal' => [['jenis' => 'sihir']],
        'jenis berupa array' => [['jenis' => ['otomasi_test']]],
        'teknologi tidak dikenal' => [['teknologi' => ['tidak-ada']]],
        'teknologi bukan string' => [['teknologi' => [['x' => 1]]]],
        'teknologi skrip' => [['teknologi' => ['<script>alert(1)</script>']]],
    ]);

    it('menerima teknologi tunggal sebagai string', function () {
        $this->get(route('proyek.index').'?teknologi=jaringan')
            ->assertSeeText('Helpdesk')
            ->assertDontSeeText('API Manual');
    });

    it('menampilkan form GET yang mencerminkan pilihan dan hanya teknologi yang dipakai proyek terbit', function () {
        Skill::factory()->create(['name' => 'Tidak Terpakai', 'slug' => 'tidak-terpakai']);
        $draf = Project::factory()->create();
        $draf->skills()->attach(Skill::factory()->create(['name' => 'Hanya Di Draf']));

        $this->get(route('proyek.index', ['jenis' => 'manual_test', 'teknologi' => ['postman']]))
            ->assertSee('method="GET"', false)
            ->assertSee('action="'.route('proyek.index').'"', false)
            ->assertSee('<option value="manual_test" selected>', false)
            ->assertSee('value="postman" checked', false)
            ->assertSee('<label for="teknologi-postman"', false)
            ->assertDontSeeText(['Tidak Terpakai', 'Hanya Di Draf']);
    });
});

describe('detail proyek', function () {
    it('menampilkan deskripsi, peran, teknologi, galeri, dan tautan', function () {
        $proyek = Project::factory()->published()->create([
            'title' => 'Otomasi Regresi',
            'description_html' => '<h2>Latar</h2><p>Isi <strong>tebal</strong>.</p>',
            'role' => 'Menyusun skenario uji.',
            'demo_url' => 'https://demo.contoh.test',
            'repo_url' => 'https://github.com/contoh/regresi',
        ]);
        $proyek->skills()->attach(Skill::factory()->create(['name' => 'Playwright']));
        $pertama = sampul($proyek, 'Layar pertama', 1);
        $kedua = sampul($proyek, 'Layar kedua', 2, false);

        $respons = $this->get(route('proyek.show', $proyek));

        $respons->assertOk()
            ->assertSeeText(['Otomasi Regresi', 'Menyusun skenario uji.', 'Playwright'])
            ->assertSee('<h2>Latar</h2><p>Isi <strong>tebal</strong>.</p>', false)
            ->assertSee('alt="Layar pertama"', false)
            ->assertSee('src="'.$kedua->url().'"', false)
            ->assertSee('width="1600" height="900"', false)
            ->assertSee('href="https://demo.contoh.test" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('href="https://github.com/contoh/regresi" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('<title>Otomasi Regresi · '.config('app.name').'</title>', false);

        // Gambar pertama dimuat langsung, sisanya lazy.
        preg_match_all('/<img[^>]+>/', (string) $respons->getContent(), $gambar);
        $galeri = array_values(array_filter($gambar[0], fn (string $tag) => str_contains($tag, 'media/')));
        expect($galeri)->toHaveCount(2)
            ->and($galeri[0])->not->toContain('loading="lazy"')
            ->and($galeri[1])->toContain('loading="lazy"');
    });

    it('tidak menampilkan tautan demo/repo yang kosong', function () {
        $proyek = Project::factory()->published()->create(['demo_url' => null, 'repo_url' => null]);

        $this->get(route('proyek.show', $proyek))->assertOk()->assertDontSeeText(['Lihat demo', 'Lihat kode']);
    });

    it('menandai menu Proyek aktif', function () {
        $proyek = Project::factory()->published()->create();

        $this->get(route('proyek.show', $proyek))
            ->assertSee('href="'.route('proyek.index').'" aria-current="page"', false);
    });

    it('mengembalikan 404 untuk draf dan slug yang tidak ada', function () {
        $draf = Project::factory()->create(['slug' => 'masih-draf']);

        $this->get(route('proyek.show', $draf))->assertNotFound();
        $this->get('/proyek/tidak-ada')->assertNotFound();
    });
});
