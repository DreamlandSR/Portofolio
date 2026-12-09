<?php

use App\Models\CvFile;
use App\Models\Profile;
use App\Services\CvService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function cvAktif(string $isi = "%PDF-1.4\n%%EOF\n"): void
{
    app(CvService::class)->store(UploadedFile::fake()->createWithContent('apa-saja.pdf', $isi));
}

it('mengembalikan 404 bila belum ada CV', function () {
    $this->get(route('cv.unduh'))->assertNotFound();
});

it('mengirim CV aktif sebagai lampiran PDF bernama rapi dari profil', function () {
    Profile::factory()->create(['name' => 'Nama Contoh Saja']);
    cvAktif("%PDF-1.4\nISI-AKTIF\n%%EOF\n");

    $respons = $this->get(route('cv.unduh'));

    $respons->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertDownload('CV-Nama-Contoh-Saja.pdf');
    expect($respons->headers->get('Content-Disposition'))->toStartWith('attachment;')
        ->and($respons->streamedContent())->toContain('ISI-AKTIF');
});

it('mengirim versi yang aktif, bukan yang terbaru', function () {
    cvAktif("%PDF-1.4\nVERSI-LAMA\n%%EOF\n");
    $lama = CvFile::query()->sole();
    cvAktif("%PDF-1.4\nVERSI-BARU\n%%EOF\n");
    app(CvService::class)->activate($lama);

    expect($this->get(route('cv.unduh'))->streamedContent())->toContain('VERSI-LAMA');
});

it('membuat nama file aman dari nama profil beraksen dan bersimbol', function () {
    Profile::factory()->create(['name' => 'Rény "Ö" / Saputra.."']);
    cvAktif();

    $this->get(route('cv.unduh'))->assertDownload('CV-Reny-O-Saputra.pdf');
});

it('memakai nama CV.pdf bila profil belum diisi', function () {
    cvAktif();

    $this->get(route('cv.unduh'))->assertDownload('CV.pdf');
});

it('mengembalikan 404 bila file CV aktif hilang dari disk', function () {
    cvAktif();
    Storage::disk('local')->delete(CvFile::query()->sole()->path);

    $this->get(route('cv.unduh'))->assertNotFound();
});

it('tidak bisa diakses lewat URL storage publik', function () {
    cvAktif();
    $path = CvFile::query()->sole()->path;

    Storage::disk('public')->assertMissing($path);
    $this->get('/storage/'.$path)->assertNotFound();
});

it('membatasi laju unduhan', function () {
    cvAktif();

    foreach (range(1, 30) as $i) {
        $this->get(route('cv.unduh'))->assertOk();
    }

    $this->get(route('cv.unduh'))->assertStatus(429);
});
