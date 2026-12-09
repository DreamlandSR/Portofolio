<?php

use App\Enums\MediaCollection;
use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * @param  array<string, mixed>  $ganti
 * @return array<string, mixed>
 */
function dataArtikel(array $ganti = []): array
{
    return array_merge([
        'title' => 'Menulis Kasus Uji yang Baik',
        'slug' => '',
        'excerpt' => 'Ringkasan artikel.',
        'body_md' => "## Pengantar\n\n".str_repeat('kata ', 450),
        'category_id' => Category::query()->value('id') ?? Category::factory()->create()->id,
        'tags' => [],
        'status' => PublishStatus::Draft->value,
    ], $ganti);
}

beforeEach(function () {
    config(['services.internal.url' => 'http://127.0.0.1:8090', 'services.internal.token' => str_repeat('t', 40)]);
    Storage::fake('public');
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

it('menampilkan daftar artikel dengan status dan kategori', function () {
    $kategori = Category::factory()->create(['name' => 'Pengujian']);
    Post::factory()->for($kategori)->published()->create(['title' => 'Artikel Terbit']);
    Post::factory()->for($kategori)->create(['title' => 'Artikel Draf']);

    $this->actingAs($this->admin)->get(route('admin.artikel.index'))
        ->assertOk()
        ->assertSeeText(['Artikel Terbit', 'Artikel Draf', 'Terbit', 'Draf', 'Pengujian'])
        ->assertSee('href="'.route('admin.kategori.index').'"', false)
        ->assertSee('href="'.route('admin.tag.index').'"', false);
});

it('menampilkan pilihan kategori, tag, dan tombol pratinjau di form', function () {
    Category::factory()->create(['name' => 'Pengujian']);
    $tag = Tag::factory()->create(['name' => 'API']);

    $this->actingAs($this->admin)->get(route('admin.artikel.create'))
        ->assertOk()
        ->assertSeeText(['Pengujian', 'API'])
        ->assertSee('name="tags[]" value="'.$tag->id.'"', false)
        ->assertSee('data-pratinjau="'.route('admin.markdown.pratinjau').'"', false);
});

it('mengarahkan ke pembuatan kategori bila belum ada kategori', function () {
    $this->actingAs($this->admin)->get(route('admin.artikel.create'))
        ->assertOk()
        ->assertSee('href="'.route('admin.kategori.create').'"', false);
});

it('menambah artikel: slug otomatis, HTML, waktu baca, dan tag', function () {
    $tags = Tag::factory()->count(2)->create();

    $this->actingAs($this->admin)
        ->post(route('admin.artikel.store'), dataArtikel(['tags' => $tags->pluck('id')->all()]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('sukses');

    $artikel = Post::query()->sole();
    expect($artikel->slug)->toBe('menulis-kasus-uji-yang-baik')
        ->and($artikel->body_html)->toContain('<h2>Pengantar</h2>')
        ->and($artikel->reading_minutes)->toBe(3)
        ->and($artikel->published_at)->toBeNull()
        ->and($artikel->tags->pluck('id')->sort()->values()->all())->toBe($tags->pluck('id')->sort()->values()->all());
});

it('mengisi published_at saat pertama terbit saja', function () {
    Carbon::setTestNow('2026-12-11 08:00:00');
    $this->actingAs($this->admin)->post(route('admin.artikel.store'), dataArtikel(['status' => 'published']));
    $artikel = Post::query()->sole();

    Carbon::setTestNow('2026-12-20 08:00:00');
    $this->actingAs($this->admin)->put(route('admin.artikel.update', $artikel), dataArtikel(['status' => 'published', 'slug' => $artikel->slug, 'title' => 'Judul Baru']));

    expect($artikel->fresh()?->published_at?->toDateTimeString())->toBe('2026-12-11 08:00:00');
    Carbon::setTestNow();
});

it('menolak input artikel yang tidak valid', function (Closure $ganti, string $field) {
    Post::factory()->create(['slug' => 'sudah-ada']);

    $this->actingAs($this->admin)
        ->post(route('admin.artikel.store'), dataArtikel($ganti()))
        ->assertSessionHasErrors($field);

    expect(Post::query()->count())->toBe(1);
})->with([
    'judul kosong' => [fn () => ['title' => ''], 'title'],
    'ringkasan > 300' => [fn () => ['excerpt' => str_repeat('a', 301)], 'excerpt'],
    'isi kosong' => [fn () => ['body_md' => ''], 'body_md'],
    'slug duplikat' => [fn () => ['slug' => 'sudah-ada'], 'slug'],
    'kategori kosong' => [fn () => ['category_id' => ''], 'category_id'],
    'kategori tidak ada' => [fn () => ['category_id' => 999999], 'category_id'],
    'tag tidak ada' => [fn () => ['tags' => [999999]], 'tags.0'],
    'status tidak dikenal' => [fn () => ['status' => 'arsip'], 'status'],
]);

it('mengubah artikel dan menyinkronkan tag', function () {
    [$lama, $baru] = Tag::factory()->count(2)->create();
    $artikel = Post::factory()->create(['slug' => 'artikel-saya']);
    $artikel->tags()->attach($lama);

    $this->actingAs($this->admin)
        ->put(route('admin.artikel.update', $artikel), dataArtikel(['slug' => 'artikel-saya', 'body_md' => 'Singkat.', 'tags' => [$baru->id]]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.artikel.edit', $artikel));

    $artikel->refresh();
    expect($artikel->tags->pluck('id')->all())->toBe([$baru->id])
        ->and($artikel->body_html)->toBe('<p>Singkat.</p>')
        ->and($artikel->reading_minutes)->toBe(1);
});

it('mengunggah sampul lewat service dengan alt wajib', function () {
    Http::fake(['*/v1/images/optimize' => Http::response(responsOptimasi())]);

    $this->actingAs($this->admin)
        ->post(route('admin.artikel.store'), dataArtikel(['cover' => UploadedFile::fake()->image('s.jpg'), 'cover_alt' => 'Ilustrasi kasus uji']))
        ->assertSessionHasNoErrors();

    $sampul = Post::query()->sole()->cover;
    expect($sampul?->collection)->toBe(MediaCollection::Cover)
        ->and($sampul?->alt)->toBe('Ilustrasi kasus uji');
    Storage::disk('public')->assertExists([$sampul->path, $sampul->thumb_path]);
    Http::assertSent(fn ($r) => collect($r->data())->keyBy('name')['max_width']['contents'] === '1600');
});

it('mewajibkan alt sampul tanpa memanggil service', function () {
    Http::fake();

    $this->actingAs($this->admin)
        ->post(route('admin.artikel.store'), dataArtikel(['cover' => UploadedFile::fake()->image('s.jpg'), 'cover_alt' => '']))
        ->assertSessionHasErrors('cover_alt');

    Http::assertNothingSent();
});

it('tidak menyimpan artikel maupun file bila service gagal saat mengunggah sampul', function () {
    Http::fake(['*' => Http::response(['error' => ['code' => 'busy', 'message' => 'x']], 503)]);

    $this->actingAs($this->admin)
        ->from(route('admin.artikel.create'))
        ->post(route('admin.artikel.store'), dataArtikel(['cover' => UploadedFile::fake()->image('s.jpg'), 'cover_alt' => 'Alt']))
        ->assertRedirect(route('admin.artikel.create'))
        ->assertSessionHasErrors(['cover' => 'Layanan optimasi gambar sedang tidak tersedia. Coba lagi beberapa saat.'])
        ->assertSessionHasInput('title', 'Menulis Kasus Uji yang Baik');

    expect(Post::query()->count())->toBe(0)
        ->and(Media::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('mengganti sampul dan menghapus file lama', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);
    $this->actingAs($this->admin)->post(route('admin.artikel.store'), dataArtikel(['cover' => UploadedFile::fake()->image('a.jpg'), 'cover_alt' => 'Lama']));
    $artikel = Post::query()->sole();
    $lama = $artikel->cover;

    $this->actingAs($this->admin)->put(route('admin.artikel.update', $artikel), dataArtikel([
        'slug' => $artikel->slug, 'cover' => UploadedFile::fake()->image('b.jpg'), 'cover_alt' => 'Baru',
    ]))->assertSessionHasNoErrors();

    expect(Media::query()->count())->toBe(1)
        ->and($artikel->fresh()?->cover?->alt)->toBe('Baru');
    Storage::disk('public')->assertMissing([$lama->path, $lama->thumb_path]);
});

it('menghapus artikel beserta sampul dan tautan tag', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);
    $this->actingAs($this->admin)->post(route('admin.artikel.store'), dataArtikel([
        'cover' => UploadedFile::fake()->image('a.jpg'), 'cover_alt' => 'Alt', 'tags' => [Tag::factory()->create()->id],
    ]));
    $artikel = Post::query()->sole();
    $sampul = $artikel->cover;

    $this->actingAs($this->admin)->delete(route('admin.artikel.destroy', $artikel))
        ->assertRedirect(route('admin.artikel.index'))
        ->assertSessionHas('sukses');

    expect(Post::query()->count())->toBe(0)
        ->and(Media::query()->count())->toBe(0);
    Storage::disk('public')->assertMissing([$sampul->path, $sampul->thumb_path]);
    $this->assertDatabaseCount('post_tag', 0);
});

it('menolak slug "rss" karena dipakai halaman berlangganan', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.artikel.store'), dataArtikel(['slug' => 'rss']))
        ->assertSessionHasErrors(['slug' => 'Slug ini dipakai sistem (/blog/rss); pilih slug lain.']);

    $this->actingAs($this->admin)
        ->post(route('admin.artikel.store'), dataArtikel(['title' => 'RSS', 'slug' => '']))
        ->assertSessionHasErrors('slug');
});
