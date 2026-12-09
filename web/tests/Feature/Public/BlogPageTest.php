<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

function artikelTerbit(array $atribut = [], ?string $tanggal = null): Post
{
    $artikel = Post::factory()->published()->create($atribut);
    if ($tanggal !== null) {
        $artikel->forceFill(['published_at' => Carbon::parse($tanggal)])->save();
    }

    return $artikel;
}

describe('daftar blog', function () {
    it('menampilkan artikel terbit terbaru dulu dengan tanggal, waktu baca, dan kategori; draf tersembunyi', function () {
        $kategori = Category::factory()->create(['name' => 'Pengujian']);
        artikelTerbit(['title' => 'Artikel Lama', 'category_id' => $kategori->id, 'reading_minutes' => 4], '2026-01-05 10:00');
        artikelTerbit(['title' => 'Artikel Baru', 'category_id' => $kategori->id], '2026-11-20 10:00');
        Post::factory()->create(['title' => 'Draf Rahasia']);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSeeTextInOrder(['Artikel Baru', 'Artikel Lama'])
            ->assertSeeText(['20 Nov 2026', '4 menit baca', 'Pengujian'])
            ->assertSee('<time datetime="2026-11-20', false)
            ->assertDontSeeText('Draf Rahasia');
    });

    it('memaginasi 10 artikel per halaman', function () {
        foreach (range(1, 11) as $i) {
            artikelTerbit(['title' => "Artikel Nomor {$i}"], "2026-01-{$i} 10:00");
        }

        $halaman1 = (string) $this->get(route('blog.index'))->getContent();
        expect(substr_count($halaman1, 'data-kartu-artikel'))->toBe(10)
            ->and($halaman1)->toContain('Artikel Nomor 11')
            ->and($halaman1)->not->toContain('Artikel Nomor 1<');

        $this->get(route('blog.index', ['page' => 2]))->assertSeeText('Artikel Nomor 1');
    });

    it('menampilkan pesan bila belum ada artikel', function () {
        Post::factory()->create();

        $this->get(route('blog.index'))->assertOk()->assertSeeText('Belum ada artikel');
    });

    it('menyediakan tautan RSS di halaman blog', function () {
        $this->get(route('blog.index'))
            ->assertSee('<link rel="alternate" type="application/rss+xml" title="'.e(config('app.name')).' — Blog" href="'.route('feed').'">', false);
    });

    it('mencegah N+1 di daftar', function () {
        $hitung = function (int $jumlah): int {
            Post::query()->delete();
            Post::factory()->published()->count($jumlah)->create()->each(fn (Post $p) => $p->tags()->attach(Tag::factory()->count(2)->create()));

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('blog.index'))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        expect($hitung(10))->toBe($hitung(2));
    });
});

describe('kategori dan tag', function () {
    beforeEach(function () {
        $this->pengujian = Category::factory()->create(['name' => 'Pengujian', 'slug' => 'pengujian']);
        $this->infra = Category::factory()->create(['name' => 'Infrastruktur', 'slug' => 'infrastruktur']);
        $this->api = Tag::factory()->create(['name' => 'API', 'slug' => 'api']);

        $this->a = artikelTerbit(['title' => 'Uji API', 'category_id' => $this->pengujian->id]);
        $this->a->tags()->attach($this->api);
        $this->b = artikelTerbit(['title' => 'Jaringan Kantor', 'category_id' => $this->infra->id]);
        $draf = Post::factory()->create(['title' => 'Draf API', 'category_id' => $this->pengujian->id]);
        $draf->tags()->attach($this->api);
    });

    it('menampilkan artikel per kategori', function () {
        $this->get(route('blog.kategori', $this->pengujian))
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSeeText(['Kategori: Pengujian', 'Uji API'])
            ->assertDontSeeText(['Jaringan Kantor', 'Draf API']);
    });

    it('menampilkan artikel per tag', function () {
        $this->get(route('blog.tag', $this->api))
            ->assertOk()
            ->assertSeeText(['Tag: API', 'Uji API'])
            ->assertDontSeeText(['Jaringan Kantor', 'Draf API']);
    });

    it('mengembalikan 404 untuk kategori atau tag yang tidak ada', function () {
        $this->get('/blog/kategori/tidak-ada')->assertNotFound();
        $this->get('/blog/tag/tidak-ada')->assertNotFound();
    });
});

describe('detail artikel', function () {
    it('menampilkan judul, tanggal, waktu baca, kategori, tag, dan isi HTML', function () {
        $kategori = Category::factory()->create(['name' => 'Pengujian']);
        $tag = Tag::factory()->create(['name' => 'Regresi']);
        $artikel = artikelTerbit([
            'title' => 'Menulis Kasus Uji',
            'excerpt' => 'Ringkasan untuk meta.',
            'category_id' => $kategori->id,
            'reading_minutes' => 6,
            'body_html' => '<h2>Pengantar</h2><pre data-lang="php" class="notranslate"><span class="hl-variable">$x</span></pre>',
        ], '2026-12-01 09:00');
        $artikel->tags()->attach($tag);

        $this->get(route('blog.show', $artikel))
            ->assertOk()
            ->assertSee('<title>Menulis Kasus Uji · '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="Ringkasan untuk meta.">', false)
            ->assertSee('<time datetime="2026-12-01', false)
            ->assertSeeText(['1 Des 2026', '6 menit baca'])
            ->assertSee('href="'.route('blog.kategori', $kategori).'"', false)
            ->assertSee('href="'.route('blog.tag', $tag).'"', false)
            ->assertSee('<h2>Pengantar</h2><pre data-lang="php" class="notranslate">', false)
            ->assertSee('href="'.route('feed').'"', false);
    });

    it('mengembalikan 404 untuk draf dan slug yang tidak ada', function () {
        $draf = Post::factory()->create(['slug' => 'masih-draf']);

        $this->get(route('blog.show', $draf))->assertNotFound();
        $this->get('/blog/tidak-ada')->assertNotFound();
    });

    it('menandai menu Blog aktif', function () {
        $artikel = artikelTerbit();

        $this->get(route('blog.show', $artikel))->assertSee('href="'.route('blog.index').'" aria-current="page"', false);
    });
});

it('mengisi tanggal terbit dari factory walau event model dimatikan (seeder)', function () {
    $artikel = Post::withoutEvents(fn () => Post::factory()->published()->create());

    expect($artikel->published_at)->not->toBeNull();
});

describe('halaman berlangganan RSS', function () {
    it('menjelaskan cara berlangganan dan menautkan feed', function () {
        $this->get(route('blog.rss'))
            ->assertOk()
            ->assertSeeText(['Berlangganan via RSS', 'aplikasi pembaca feed', 'Buka feed RSS (XML)'])
            ->assertSee('value="'.route('feed').'"', false)
            ->assertSee('<label for="alamat-feed"', false)
            ->assertSee('data-salin="#alamat-feed"', false)
            ->assertSee('href="'.route('feed').'"', false);
    });

    it('ditautkan dari halaman blog, sementara <link rel="alternate"> tetap ke feed', function () {
        $this->get(route('blog.index'))
            ->assertSee('href="'.route('blog.rss').'"', false)
            ->assertSee('type="application/rss+xml" title="'.e(config('app.name')).' — Blog" href="'.route('feed').'"', false);
    });

    it('tidak tertimpa route detail artikel', function () {
        $this->get('/blog/rss')->assertOk()->assertSeeText('Berlangganan via RSS');
    });
});
