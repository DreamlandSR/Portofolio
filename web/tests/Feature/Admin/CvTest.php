<?php

use App\Models\CvFile;
use App\Models\User;
use App\Services\CvService;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

const ISI_PDF = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";

function pdfPalsu(string $nama = 'cv-saya.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nama, ISI_PDF);
}

function unggahCv(UploadedFile $file): CvFile
{
    return app(CvService::class)->store($file);
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

it('menampilkan halaman CV kosong dengan form upload', function () {
    $this->actingAs($this->admin)->get(route('admin.cv.index'))
        ->assertOk()
        ->assertSeeText('Belum ada CV.')
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('accept="application/pdf"', false);
});

it('mengunggah PDF ke disk privat dengan nama acak dan menjadikannya aktif', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.cv.store'), ['cv' => pdfPalsu('CV Nama Asli.pdf')])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.cv.index'))
        ->assertSessionHas('sukses');

    $cv = CvFile::query()->sole();
    expect($cv->is_active)->toBeTrue()
        ->and($cv->size_bytes)->toBe(strlen(ISI_PDF))
        ->and($cv->path)->toMatch('/^cv\/[0-9a-f-]{36}\.pdf$/')
        ->and($cv->path)->not->toContain('Nama');

    Storage::disk('local')->assertExists($cv->path);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('menjadikan unggahan baru aktif dan menyimpan yang lama sebagai riwayat', function () {
    $lama = unggahCv(pdfPalsu());

    $this->actingAs($this->admin)->post(route('admin.cv.store'), ['cv' => pdfPalsu()]);

    expect(CvFile::query()->count())->toBe(2)
        ->and(CvFile::query()->where('is_active', true)->count())->toBe(1)
        ->and($lama->fresh()?->is_active)->toBeFalse();
});

it('menolak file yang bukan PDF', function (Closure $file) {
    $this->actingAs($this->admin)
        ->post(route('admin.cv.store'), ['cv' => $file()])
        ->assertSessionHasErrors('cv');

    expect(CvFile::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'gambar' => fn () => UploadedFile::fake()->image('cv.png'),
    'teks berekstensi .pdf' => fn () => UploadedFile::fake()->createWithContent('cv.pdf', 'bukan pdf, hanya teks'),
    'html berekstensi .pdf' => fn () => UploadedFile::fake()->createWithContent('cv.pdf', '<html><script>alert(1)</script></html>'),
    'pdf berekstensi .exe' => fn () => UploadedFile::fake()->createWithContent('cv.exe', ISI_PDF),
    'kosong' => fn () => UploadedFile::fake()->createWithContent('cv.pdf', ''),
    'penanda PDF tidak di awal' => fn () => UploadedFile::fake()->createWithContent('cv.pdf', 'abc'.ISI_PDF),
]);

it('menolak PDF lebih dari 5 MB', function () {
    $besar = UploadedFile::fake()->createWithContent('cv.pdf', ISI_PDF.str_repeat('0', 5 * 1024 * 1024));

    $this->actingAs($this->admin)
        ->post(route('admin.cv.store'), ['cv' => $besar])
        ->assertSessionHasErrors(['cv' => 'CV tidak boleh lebih dari 5120 kilobyte.']);
});

it('mewajibkan file', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.cv.store'), [])
        ->assertSessionHasErrors('cv');
});

it('menampilkan riwayat dengan penanda aktif', function () {
    unggahCv(pdfPalsu());
    unggahCv(pdfPalsu());

    $this->actingAs($this->admin)->get(route('admin.cv.index'))
        ->assertOk()
        ->assertSeeText('Aktif')
        ->assertSeeText('Jadikan aktif');
});

it('menjadikan versi lama aktif kembali, hanya satu yang aktif', function () {
    $lama = unggahCv(pdfPalsu());
    $baru = unggahCv(pdfPalsu());

    $this->actingAs($this->admin)
        ->patch(route('admin.cv.activate', $lama))
        ->assertRedirect(route('admin.cv.index'))
        ->assertSessionHas('sukses');

    expect($lama->fresh()?->is_active)->toBeTrue()
        ->and($baru->fresh()?->is_active)->toBeFalse()
        ->and(CvFile::query()->where('is_active', true)->count())->toBe(1);
});

it('menghapus CV beserta filenya', function () {
    $lama = unggahCv(pdfPalsu());
    unggahCv(pdfPalsu());

    $this->actingAs($this->admin)
        ->delete(route('admin.cv.destroy', $lama))
        ->assertRedirect(route('admin.cv.index'))
        ->assertSessionHas('sukses');

    expect(CvFile::query()->count())->toBe(1);
    Storage::disk('local')->assertMissing($lama->path);
});

it('mengaktifkan versi terbaru yang tersisa saat CV aktif dihapus', function () {
    $pertama = unggahCv(pdfPalsu());
    $kedua = unggahCv(pdfPalsu());
    $aktif = unggahCv(pdfPalsu());

    $this->actingAs($this->admin)->delete(route('admin.cv.destroy', $aktif));

    expect($kedua->fresh()?->is_active)->toBeTrue()
        ->and($pertama->fresh()?->is_active)->toBeFalse();
});

it('tidak menyisakan CV aktif setelah CV terakhir dihapus', function () {
    $cv = unggahCv(pdfPalsu());

    $this->actingAs($this->admin)->delete(route('admin.cv.destroy', $cv));

    expect(CvFile::query()->count())->toBe(0)
        ->and(app(CvService::class)->active())->toBeNull();
});

it('menolak tamu dan non-admin', function (string $method, Closure $url) {
    $cv = unggahCv(pdfPalsu());
    $user = User::factory()->withTwoFactor()->create();

    $this->{$method}($url($cv))->assertRedirect(route('login'));
    $this->actingAs($user)->{$method}($url($cv), ['cv' => pdfPalsu()])->assertForbidden();

    expect(CvFile::query()->count())->toBe(1)
        ->and($cv->fresh()?->is_active)->toBeTrue();
})->with([
    'index' => ['get', fn (CvFile $cv) => route('admin.cv.index')],
    'store' => ['post', fn (CvFile $cv) => route('admin.cv.store')],
    'activate' => ['patch', fn (CvFile $cv) => route('admin.cv.activate', $cv)],
    'destroy' => ['delete', fn (CvFile $cv) => route('admin.cv.destroy', $cv)],
]);

it('menolak non-admin lewat Gate di controller bila middleware can:admin terlewat', function (string $method, Closure $url) {
    $cv = unggahCv(pdfPalsu());
    $user = User::factory()->withTwoFactor()->create();

    $this->withoutMiddleware(Authorize::class)
        ->actingAs($user)->{$method}($url($cv), ['cv' => pdfPalsu()])
        ->assertForbidden();
})->with([
    'index' => ['get', fn (CvFile $cv) => route('admin.cv.index')],
    'store' => ['post', fn (CvFile $cv) => route('admin.cv.store')],
    'activate' => ['patch', fn (CvFile $cv) => route('admin.cv.activate', $cv)],
    'destroy' => ['delete', fn (CvFile $cv) => route('admin.cv.destroy', $cv)],
]);

it('menampilkan menu CV dengan penanda halaman aktif', function () {
    $this->actingAs($this->admin)->get(route('admin.cv.index'))
        ->assertSee('href="'.route('admin.cv.index').'" aria-current="page"', false);
});
