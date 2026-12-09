<?php

use App\Enums\MediaCollection;
use App\Models\Media;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['services.internal.url' => 'http://127.0.0.1:8090', 'services.internal.token' => str_repeat('t', 40)]);
    Storage::fake('public');
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

/**
 * @param  array<string, mixed>  $ganti
 * @return array<string, mixed>
 */
function dataProfilFoto(array $ganti = []): array
{
    return array_merge([
        'name' => 'Nama Contoh',
        'headline' => 'Quality Assurance',
        'intro' => 'Perkenalan.',
        'bio_md' => 'Bio.',
        'photo' => UploadedFile::fake()->image('foto.jpg', 900, 900),
        'photo_alt' => 'Foto Nama Contoh tersenyum',
    ], $ganti);
}

it('menampilkan field foto dan alt di form profil', function () {
    $this->actingAs($this->admin)->get(route('admin.profil.edit'))
        ->assertOk()
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('name="photo"', false)
        ->assertSee('accept="image/jpeg,image/png,image/webp"', false)
        ->assertSee('name="photo_alt"', false);
});

it('mengunggah foto profil lewat service dan menyimpannya', function () {
    Http::fake(['*/v1/images/optimize' => Http::response(responsOptimasi(800, 800, 240, 240))]);

    $this->actingAs($this->admin)
        ->put(route('admin.profil.update'), dataProfilFoto())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.profil.edit'));

    $foto = Profile::query()->sole()->photo;
    expect($foto)->not->toBeNull()
        ->and($foto?->collection)->toBe(MediaCollection::Photo)
        ->and($foto?->alt)->toBe('Foto Nama Contoh tersenyum');
    Storage::disk('public')->assertExists([$foto->path, $foto->thumb_path]);

    $this->actingAs($this->admin)->get(route('admin.profil.edit'))
        ->assertSee('src="'.Storage::disk('public')->url($foto->thumb_path).'"', false)
        ->assertSee('alt="Foto Nama Contoh tersenyum"', false);
});

it('mewajibkan teks alt saat mengunggah foto, tanpa memanggil service', function () {
    Http::fake();

    $this->actingAs($this->admin)
        ->put(route('admin.profil.update'), dataProfilFoto(['photo_alt' => '']))
        ->assertSessionHasErrors('photo_alt');

    Http::assertNothingSent();
    expect(Media::query()->count())->toBe(0);
});

it('menolak file yang bukan gambar atau terlalu besar, tanpa memanggil service', function (Closure $file) {
    Http::fake();

    $this->actingAs($this->admin)
        ->put(route('admin.profil.update'), dataProfilFoto(['photo' => $file()]))
        ->assertSessionHasErrors('photo');

    Http::assertNothingSent();
})->with([
    'pdf' => fn () => UploadedFile::fake()->create('foto.pdf', 100, 'application/pdf'),
    'gif' => fn () => UploadedFile::fake()->image('foto.gif'),
    'svg' => fn () => UploadedFile::fake()->createWithContent('foto.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    '> 5 MB' => fn () => UploadedFile::fake()->image('foto.jpg')->size(5121),
]);

it('menampilkan pesan jelas dan tidak menyimpan apa pun saat service tidak tersedia', function (Closure $palsu) {
    Http::fake($palsu);
    Profile::factory()->create(['name' => 'Nama Lama']);

    $this->actingAs($this->admin)
        ->from(route('admin.profil.edit'))
        ->put(route('admin.profil.update'), dataProfilFoto(['name' => 'Nama Baru']))
        ->assertRedirect(route('admin.profil.edit'))
        ->assertSessionHasErrors(['photo' => 'Layanan optimasi gambar sedang tidak tersedia. Coba lagi beberapa saat.'])
        ->assertSessionHasInput('name', 'Nama Baru');

    expect(Media::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and(Profile::query()->sole()->name)->toBe('Nama Lama');
})->with([
    '503' => fn () => fn () => Http::response(['error' => ['code' => 'busy', 'message' => 'x']], 503),
    'timeout' => fn () => fn () => throw new ConnectionException('cURL error 28: Operation timed out'),
]);

it('mengganti foto lama dan menghapus file lamanya', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);
    $this->actingAs($this->admin)->put(route('admin.profil.update'), dataProfilFoto());
    $lama = Profile::query()->sole()->photo;

    $this->actingAs($this->admin)->put(route('admin.profil.update'), dataProfilFoto(['photo_alt' => 'Foto baru']));

    $baru = Profile::query()->sole()->photo;
    expect(Media::query()->count())->toBe(1)
        ->and($baru?->id)->not->toBe($lama?->id)
        ->and($baru?->alt)->toBe('Foto baru');
    Storage::disk('public')->assertMissing([$lama->path, $lama->thumb_path]);
});

it('memperbarui alt foto yang ada tanpa mengunggah ulang', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);
    $this->actingAs($this->admin)->put(route('admin.profil.update'), dataProfilFoto());

    $data = dataProfilFoto(['photo_alt' => 'Alt diperbarui']);
    unset($data['photo']);
    $this->actingAs($this->admin)->put(route('admin.profil.update'), $data)->assertSessionHasNoErrors();

    Http::assertSentCount(1);
    expect(Profile::query()->sole()->photo?->alt)->toBe('Alt diperbarui');
});

it('mewajibkan alt bila foto sudah ada', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);
    $this->actingAs($this->admin)->put(route('admin.profil.update'), dataProfilFoto());

    $data = dataProfilFoto(['photo_alt' => '']);
    unset($data['photo']);
    $this->actingAs($this->admin)->put(route('admin.profil.update'), $data)->assertSessionHasErrors('photo_alt');
});

it('tetap bisa menyimpan profil tanpa foto', function () {
    Http::fake();
    $data = dataProfilFoto(['photo_alt' => '']);
    unset($data['photo']);

    $this->actingAs($this->admin)->put(route('admin.profil.update'), $data)->assertSessionHasNoErrors();

    Http::assertNothingSent();
    expect(Profile::query()->sole()->photo)->toBeNull();
});

it('menghapus foto lewat route media beserta filenya', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);
    $this->actingAs($this->admin)->put(route('admin.profil.update'), dataProfilFoto());
    $foto = Profile::query()->sole()->photo;

    $this->actingAs($this->admin)
        ->from(route('admin.profil.edit'))
        ->delete(route('admin.media.destroy', $foto))
        ->assertRedirect(route('admin.profil.edit'))
        ->assertSessionHas('sukses');

    expect(Media::query()->count())->toBe(0);
    Storage::disk('public')->assertMissing([$foto->path, $foto->thumb_path]);
});

it('menolak tamu dan non-admin menghapus media', function () {
    Http::fake(['*' => Http::response(responsOptimasi())]);
    $this->actingAs($this->admin)->put(route('admin.profil.update'), dataProfilFoto());
    $foto = Profile::query()->sole()->photo;
    auth()->logout();

    $this->delete(route('admin.media.destroy', $foto))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->delete(route('admin.media.destroy', $foto))->assertForbidden();
    $this->withoutMiddleware(Authorize::class)
        ->actingAs(User::factory()->withTwoFactor()->create())
        ->delete(route('admin.media.destroy', $foto))->assertForbidden();

    expect(Media::query()->count())->toBe(1);
    Storage::disk('public')->assertExists($foto->path);
});
