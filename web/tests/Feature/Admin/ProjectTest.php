<?php

use App\Enums\MediaCollection;
use App\Enums\ProjectType;
use App\Enums\PublishStatus;
use App\Models\Media;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use App\Services\MediaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * @param  array<string, mixed>  $ganti
 * @return array<string, mixed>
 */
function dataProyek(array $ganti = []): array
{
    return array_merge([
        'title' => 'Otomasi Uji API Pembayaran',
        'slug' => '',
        'summary' => 'Ringkasan singkat proyek.',
        'description_md' => "## Latar\n\nMenguji **API**.",
        'role' => 'Menyusun skenario uji dan pipeline CI.',
        'type' => ProjectType::OtomasiTest->value,
        'demo_url' => 'https://demo.contoh.test',
        'repo_url' => 'https://github.com/contoh/proyek',
        'status' => PublishStatus::Draft->value,
        'is_featured' => '1',
        'sort_order' => '5',
        'skills' => [],
    ], $ganti);
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

it('menampilkan daftar proyek dengan status', function () {
    Project::factory()->published()->create(['title' => 'Proyek Terbit']);
    Project::factory()->create(['title' => 'Proyek Draf']);

    $this->actingAs($this->admin)->get(route('admin.proyek.index'))
        ->assertOk()
        ->assertSeeText(['Proyek Terbit', 'Proyek Draf', 'Terbit', 'Draf']);
});

it('menampilkan pesan bila belum ada proyek', function () {
    $this->actingAs($this->admin)->get(route('admin.proyek.index'))
        ->assertOk()
        ->assertSeeText('Belum ada proyek.');
});

it('menampilkan pilihan teknologi dari daftar keahlian di form tambah', function () {
    $keahlian = Skill::factory()->create(['name' => 'Postman']);

    $this->actingAs($this->admin)->get(route('admin.proyek.create'))
        ->assertOk()
        ->assertSee('name="skills[]"', false)
        ->assertSee('value="'.$keahlian->id.'"', false)
        ->assertSeeText('Postman');
});

it('menambah proyek dengan slug otomatis, teknologi, dan deskripsi HTML', function () {
    $teknologi = Skill::factory()->count(2)->create();

    $this->actingAs($this->admin)
        ->post(route('admin.proyek.store'), dataProyek(['skills' => $teknologi->pluck('id')->all()]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('sukses');

    $proyek = Project::query()->sole();
    expect($proyek->slug)->toBe('otomasi-uji-api-pembayaran')
        ->and($proyek->type)->toBe(ProjectType::OtomasiTest)
        ->and($proyek->status)->toBe(PublishStatus::Draft)
        ->and($proyek->is_featured)->toBeTrue()
        ->and($proyek->published_at)->toBeNull()
        ->and($proyek->description_html)->toContain('<strong>API</strong>')
        ->and($proyek->skills->pluck('id')->sort()->values()->all())->toBe($teknologi->pluck('id')->sort()->values()->all());
});

it('mengarahkan ke halaman ubah setelah menambah agar screenshot bisa diunggah', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.proyek.store'), dataProyek())
        ->assertRedirect(route('admin.proyek.edit', Project::query()->sole()));
});

it('mengisi published_at saat pertama terbit dan tidak mengubahnya saat terbit ulang', function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $this->actingAs($this->admin)->post(route('admin.proyek.store'), dataProyek(['status' => 'published']));
    $proyek = Project::query()->sole();
    expect($proyek->published_at?->toDateTimeString())->toBe('2026-12-10 09:00:00');

    Carbon::setTestNow('2026-12-20 09:00:00');
    $this->actingAs($this->admin)->put(route('admin.proyek.update', $proyek), dataProyek(['status' => 'draft', 'slug' => $proyek->slug]));
    $this->actingAs($this->admin)->put(route('admin.proyek.update', $proyek), dataProyek(['status' => 'published', 'slug' => $proyek->slug]));

    expect($proyek->fresh()?->published_at?->toDateTimeString())->toBe('2026-12-10 09:00:00');
    Carbon::setTestNow();
});

it('menolak input proyek yang tidak valid', function (array $ganti, string $field) {
    Project::factory()->create(['slug' => 'sudah-ada']);

    $this->actingAs($this->admin)
        ->post(route('admin.proyek.store'), dataProyek($ganti))
        ->assertSessionHasErrors($field);

    expect(Project::query()->count())->toBe(1);
})->with([
    'judul kosong' => [['title' => ''], 'title'],
    'ringkasan > 300' => [['summary' => str_repeat('a', 301)], 'summary'],
    'slug duplikat' => [['slug' => 'sudah-ada'], 'slug'],
    'slug dari judul duplikat' => [['title' => 'Sudah Ada'], 'slug'],
    'slug format salah' => [['slug' => 'Slug Salah!'], 'slug'],
    'jenis tidak dikenal' => [['type' => 'sihir'], 'type'],
    'status tidak dikenal' => [['status' => 'arsip'], 'status'],
    'demo javascript' => [['demo_url' => 'javascript:alert(1)'], 'demo_url'],
    'demo ftp' => [['demo_url' => 'ftp://contoh.test/x'], 'demo_url'],
    'repo bukan url' => [['repo_url' => 'github.com/contoh'], 'repo_url'],
    'teknologi tidak ada' => [['skills' => [999999]], 'skills.0'],
    'teknologi bukan daftar' => [['skills' => 'postman'], 'skills'],
]);

it('menerima URL demo dan repo kosong', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.proyek.store'), dataProyek(['demo_url' => '', 'repo_url' => '']))
        ->assertSessionHasNoErrors();

    expect(Project::query()->sole()->demo_url)->toBeNull();
});

it('mengubah proyek, mempertahankan slug sendiri, dan menyinkronkan teknologi', function () {
    [$lama, $baru] = Skill::factory()->count(2)->create();
    $proyek = Project::factory()->create(['slug' => 'proyek-saya']);
    $proyek->skills()->attach($lama);

    $this->actingAs($this->admin)
        ->put(route('admin.proyek.update', $proyek), dataProyek(['title' => 'Judul Baru', 'slug' => 'proyek-saya', 'skills' => [$baru->id]]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.proyek.edit', $proyek));

    $proyek->refresh();
    expect($proyek->title)->toBe('Judul Baru')
        ->and($proyek->slug)->toBe('proyek-saya')
        ->and($proyek->skills->pluck('id')->all())->toBe([$baru->id]);
});

it('menolak slug milik proyek lain saat mengubah', function () {
    Project::factory()->create(['slug' => 'milik-lain']);
    $proyek = Project::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('admin.proyek.update', $proyek), dataProyek(['slug' => 'milik-lain']))
        ->assertSessionHasErrors('slug');
});

it('menghapus proyek beserta semua screenshot dan filenya', function () {
    config(['services.internal.token' => str_repeat('t', 40)]);
    Storage::fake('public');
    Http::fake(['*' => Http::response(responsOptimasi())]);
    $proyek = Project::factory()->create();
    $lain = Project::factory()->create();
    $proyek->skills()->attach(Skill::factory()->create());
    $media = collect(range(1, 2))->map(fn () => app(MediaService::class)
        ->store($proyek, MediaCollection::Screenshots, UploadedFile::fake()->image('a.jpg'), 'Alt'));
    $milikLain = app(MediaService::class)->store($lain, MediaCollection::Screenshots, UploadedFile::fake()->image('b.jpg'), 'Alt');

    $this->actingAs($this->admin)
        ->delete(route('admin.proyek.destroy', $proyek))
        ->assertRedirect(route('admin.proyek.index'))
        ->assertSessionHas('sukses');

    expect(Project::query()->pluck('id')->all())->toBe([$lain->id])
        ->and(Media::query()->pluck('id')->all())->toBe([$milikLain->id]);
    $media->each(fn (Media $m) => Storage::disk('public')->assertMissing([$m->path, $m->thumb_path]));
    Storage::disk('public')->assertExists($milikLain->path);
    $this->assertDatabaseCount('project_skill', 0);
});
