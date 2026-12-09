<?php

use App\Enums\MediaCollection;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

function mediaSampul(Model $pemilik, MediaCollection $koleksi, string $alt): Media
{
    $media = new Media([
        'collection' => $koleksi, 'path' => "media/{$pemilik->getKey()}.webp", 'thumb_path' => "media/{$pemilik->getKey()}-thumb.webp",
        'width' => 1600, 'height' => 900, 'size_bytes' => 1, 'alt' => $alt, 'is_cover' => true, 'sort_order' => 1,
    ]);
    $media->mediable()->associate($pemilik)->save();

    return $media;
}

/**
 * @return array<string, string>
 */
function metaOg(string $html): array
{
    preg_match_all('/<meta (?:property|name)="((?:og|twitter|article):[^"]+)" content="([^"]*)">/', $html, $m, PREG_SET_ORDER);

    return collect($m)->mapWithKeys(fn ($x) => [$x[1] => html_entity_decode($x[2])])->all();
}

/**
 * @return list<array<string, mixed>>
 */
function jsonLd(string $html): array
{
    preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $m);

    return array_map(fn (string $isi) => json_decode($isi, true, flags: JSON_THROW_ON_ERROR), $m[1]);
}

describe('Open Graph & Twitter Card', function () {
    it('memakai gambar default dan tipe website di halaman biasa', function () {
        $og = metaOg((string) $this->get(route('kontak'))->getContent());

        expect($og['og:type'])->toBe('website')
            ->and($og['og:title'])->toBe('Kontak · '.config('app.name'))
            ->and($og['og:url'])->toBe(route('kontak'))
            ->and($og['og:image'])->toBe(asset('og-default.png'))
            ->and($og['og:locale'])->toBe('id_ID')
            ->and($og['twitter:card'])->toBe('summary_large_image')
            ->and($og['twitter:image'])->toBe(asset('og-default.png'))
            ->and($og)->toHaveKey('og:description')
            ->and(file_exists(public_path('og-default.png')))->toBeTrue();
    });

    it('memakai gambar sampul proyek di detail proyek', function () {
        $proyek = Project::factory()->published()->create(['title' => 'Otomasi Regresi', 'summary' => 'Ringkasan proyek.']);
        $sampul = mediaSampul($proyek, MediaCollection::Screenshots, 'Dasbor hasil uji');

        $og = metaOg((string) $this->get(route('proyek.show', $proyek))->getContent());

        expect($og['og:image'])->toBe($sampul->url())
            ->and($og['og:image:alt'])->toBe('Dasbor hasil uji')
            ->and($og['og:image:width'])->toBe('1600')
            ->and($og['og:description'])->toBe('Ringkasan proyek.')
            ->and(str_starts_with($og['og:image'], 'http'))->toBeTrue('URL gambar absolut');
    });

    it('memakai sampul artikel, tipe article, dan tanggal terbit di detail artikel', function () {
        $artikel = Post::factory()->published()->create(['title' => 'Menulis Kasus Uji', 'excerpt' => 'Ringkas.']);
        $artikel->forceFill(['published_at' => Carbon::parse('2026-12-01 09:00:00', 'UTC')])->save();
        $sampul = mediaSampul($artikel, MediaCollection::Cover, 'Ilustrasi');

        $og = metaOg((string) $this->get(route('blog.show', $artikel))->getContent());

        expect($og['og:type'])->toBe('article')
            ->and($og['og:image'])->toBe($sampul->url())
            ->and($og['article:published_time'])->toBe('2026-12-01T09:00:00+00:00');
    });

    it('meng-escape judul berbahaya di meta tag', function () {
        $proyek = Project::factory()->published()->create(['title' => 'A "kutip" & <b>tebal</b>']);

        $html = (string) $this->get(route('proyek.show', $proyek))->getContent();

        expect($html)->toContain('content="A &quot;kutip&quot; &amp; &lt;b&gt;tebal&lt;/b&gt; · ')
            ->and($html)->not->toContain('content="A "kutip"');
    });
});

describe('JSON-LD', function () {
    it('menyertakan Person di Beranda dan Tentang dengan sameAs dan foto', function (string $route) {
        $profil = Profile::factory()->create([
            'name' => 'Nama </script><script>alert(1)</script>',
            'headline' => 'Quality Assurance',
            'linkedin_url' => 'https://www.linkedin.com/in/contoh',
            'github_url' => 'https://github.com/contoh',
        ]);
        mediaSampul($profil, MediaCollection::Photo, 'Foto');

        $html = (string) $this->get(route($route))->getContent();
        $data = collect(jsonLd($html))->firstWhere('@type', 'Person');

        expect($data['@context'])->toBe('https://schema.org')
            ->and($data['name'])->toBe('Nama </script><script>alert(1)</script>')
            ->and($data['jobTitle'])->toBe('Quality Assurance')
            ->and($data['url'])->toBe(route('beranda'))
            ->and($data['sameAs'])->toBe(['https://www.linkedin.com/in/contoh', 'https://github.com/contoh'])
            ->and($data['image'])->toStartWith('http')
            ->and($html)->not->toContain('<script>alert(1)</script>');
    })->with(['beranda', 'tentang']);

    it('tidak menyertakan Person bila profil belum ada', function () {
        expect(jsonLd((string) $this->get(route('beranda'))->getContent()))->toBe([]);
    });

    it('menyertakan BlogPosting di detail artikel', function () {
        Profile::factory()->create(['name' => 'Penulis Contoh']);
        $artikel = Post::factory()->published()->create(['title' => 'Judul & "Kutip"', 'excerpt' => 'Ringkas.']);
        $artikel->forceFill(['published_at' => Carbon::parse('2026-12-01 09:00:00', 'UTC')])->save();

        $data = collect(jsonLd((string) $this->get(route('blog.show', $artikel))->getContent()))->firstWhere('@type', 'BlogPosting');

        expect($data['headline'])->toBe('Judul & "Kutip"')
            ->and($data['description'])->toBe('Ringkas.')
            ->and($data['datePublished'])->toBe('2026-12-01T09:00:00+00:00')
            ->and($data['mainEntityOfPage'])->toBe(route('blog.show', $artikel))
            ->and($data['author'])->toBe(['@type' => 'Person', 'name' => 'Penulis Contoh', 'url' => route('tentang')]);
    });
});

describe('sitemap.xml', function () {
    it('berisi halaman statis, proyek, artikel, kategori dan tag terbit dengan lastmod; tanpa draf', function () {
        $proyek = Project::factory()->published()->create(['slug' => 'proyek-terbit']);
        Project::factory()->create(['slug' => 'proyek-draf']);
        $kategori = Category::factory()->create(['slug' => 'pengujian']);
        Category::factory()->create(['slug' => 'kategori-kosong']);
        $tag = Tag::factory()->create(['slug' => 'api']);
        $artikel = Post::factory()->for($kategori)->published()->create(['slug' => 'artikel-terbit']);
        $artikel->tags()->attach($tag);
        Post::factory()->for($kategori)->create(['slug' => 'artikel-draf']);

        $respons = $this->get('/sitemap.xml')->assertOk();
        expect($respons->headers->get('Content-Type'))->toStartWith('application/xml');

        $xml = simplexml_load_string((string) $respons->getContent());
        expect($xml)->not->toBeFalse();
        $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $loc = array_map('strval', $xml->xpath('//s:url/s:loc'));

        expect($loc)->toContain(route('beranda'), route('tentang'), route('proyek.index'), route('blog.index'), route('kontak'), route('privasi'))
            ->toContain(route('proyek.show', $proyek), route('blog.show', $artikel), route('blog.kategori', $kategori), route('blog.tag', $tag))
            ->not->toContain(url('/proyek/proyek-draf'))
            ->not->toContain(url('/blog/artikel-draf'))
            ->not->toContain(url('/blog/kategori/kategori-kosong'))
            ->and(collect($loc)->filter(fn ($u) => str_contains($u, '/admin')))->toBeEmpty();

        $lastmod = (string) $xml->xpath("//s:url[s:loc='".route('blog.show', $artikel)."']/s:lastmod")[0];
        expect($lastmod)->toBe($artikel->updated_at->toAtomString());
    });
});

describe('robots.txt', function () {
    it('mengizinkan publik, memblokir /admin, dan menyertakan URL sitemap dari APP_URL', function () {
        config(['app.url' => 'https://contoh.id']);

        $respons = $this->get('/robots.txt')->assertOk();

        expect($respons->headers->get('Content-Type'))->toStartWith('text/plain')
            ->and((string) $respons->getContent())->toContain("User-agent: *\n")
            ->toContain("Disallow: /admin\n")
            ->toContain('Sitemap: https://contoh.id/sitemap.xml')
            ->and(file_exists(public_path('robots.txt')))->toBeFalse('file statis akan menimpa route');
    });
});

it('memberi title dan description unik di setiap halaman publik', function () {
    Profile::factory()->create();
    $kategori = Category::factory()->create();
    $tag = Tag::factory()->create();
    $artikel = Post::factory()->for($kategori)->published()->create();
    $artikel->tags()->attach($tag);
    $proyek = Project::factory()->published()->create();
    Project::factory()->published()->count(12)->create();

    $url = [
        route('beranda'), route('tentang'), route('proyek.index'), route('proyek.index', ['page' => 2]), route('proyek.show', $proyek),
        route('blog.index'), route('blog.kategori', $kategori), route('blog.tag', $tag), route('blog.show', $artikel),
        route('blog.rss'), route('kontak'), route('privasi'),
    ];

    $judul = [];
    $deskripsi = [];
    foreach ($url as $u) {
        $html = (string) $this->get($u)->assertOk()->getContent();
        preg_match('/<title>(.*?)<\/title>/', $html, $t);
        preg_match('/<meta name="description" content="([^"]*)">/', $html, $d);
        $judul[$u] = $t[1] ?? '';
        $deskripsi[$u] = $d[1] ?? '';
    }

    expect(array_unique($judul))->toHaveCount(count($url), 'title duplikat: '.json_encode(array_diff_assoc($judul, array_unique($judul))))
        ->and(array_unique($deskripsi))->toHaveCount(count($url), 'description duplikat: '.json_encode(array_diff_assoc($deskripsi, array_unique($deskripsi))));
});

it('menambahkan nomor halaman pada title dan description daftar halaman ke-2', function () {
    Post::factory()->published()->count(11)->create();

    $html = (string) $this->get(route('blog.index', ['page' => 2]))->assertOk()->getContent();

    expect($html)->toContain('<title>Blog — Halaman 2 · '.config('app.name').'</title>')
        ->toMatch('/<meta name="description" content="[^"]+ \(halaman 2\)\.">/');
});

it('tidak memasang Open Graph di halaman login admin', function () {
    expect((string) $this->get(route('login'))->getContent())->not->toContain('og:')->not->toContain('application/ld+json');
});

it('tidak memasang Open Graph di panel admin', function () {
    Http::fake(['*' => Http::response(status: 503)]);
    $admin = User::factory()->admin()->withTwoFactor()->create();

    expect((string) $this->actingAs($admin)->get(route('admin.dasbor'))->getContent())->not->toContain('og:');
});
