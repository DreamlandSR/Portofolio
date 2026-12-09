<?php

use App\Enums\SkillGroup;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Skill;
use App\Services\CvService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('menampilkan bio HTML dari profil', function () {
    Profile::factory()->create(['name' => 'Nama Pemilik', 'bio_html' => '<p>Bio <strong>lengkap</strong>.</p>']);

    $this->get(route('tentang'))
        ->assertOk()
        ->assertSee('<p>Bio <strong>lengkap</strong>.</p>', false)
        ->assertSee('<title>Tentang · '.config('app.name').'</title>', false);
});

it('tetap 200 dengan konten default tanpa data apa pun dan tanpa bagian kosong', function () {
    $this->get(route('tentang'))
        ->assertOk()
        ->assertSeeText(config('portofolio.deskripsi_default'))
        ->assertDontSeeText(['Pengalaman', 'Pendidikan', 'Tech stack', 'Unduh CV']);
});

it('menampilkan pengalaman terbaru dulu dengan "sekarang" untuk yang berjalan', function () {
    Experience::factory()->create(['position' => 'Staf IT', 'organization' => 'PT Lama', 'started_on' => '2019-01-01', 'ended_on' => '2021-06-30']);
    Experience::factory()->ongoing()->create(['position' => 'QA Engineer', 'organization' => 'PT Baru', 'started_on' => '2023-03-01', 'description_html' => '<ul><li>Regresi</li></ul>']);

    $this->get(route('tentang'))
        ->assertOk()
        ->assertSeeTextInOrder(['Pengalaman', 'QA Engineer', 'PT Baru', 'Mar 2023 – sekarang', 'Staf IT', 'PT Lama', 'Jan 2019 – Jun 2021'])
        ->assertSee('<ul><li>Regresi</li></ul>', false);
});

it('menampilkan pendidikan terbaru dulu', function () {
    Education::factory()->create(['institution' => 'SMK Contoh', 'start_year' => 2014, 'end_year' => 2017]);
    Education::factory()->create(['institution' => 'Universitas Contoh', 'degree' => 'S1 Sistem Informasi', 'start_year' => 2017, 'end_year' => 2021, 'description' => 'Skripsi tentang pengujian.']);

    $this->get(route('tentang'))
        ->assertSeeTextInOrder(['Pendidikan', 'Universitas Contoh', 'S1 Sistem Informasi', '2017 – 2021', 'Skripsi tentang pengujian.', 'SMK Contoh', '2014 – 2017']);
});

it('menampilkan tech stack per kelompok sesuai urutan kelompok dan keahlian', function () {
    Skill::factory()->create(['name' => 'Jira', 'group' => SkillGroup::Tools, 'sort_order' => 2]);
    Skill::factory()->create(['name' => 'Postman', 'group' => SkillGroup::Tools, 'sort_order' => 1]);
    Skill::factory()->create(['name' => 'Selenium', 'group' => SkillGroup::Testing, 'sort_order' => 1, 'level' => 4]);

    $this->get(route('tentang'))
        ->assertSeeTextInOrder(['Tech stack', SkillGroup::Testing->label(), 'Selenium', SkillGroup::Tools->label(), 'Postman', 'Jira'])
        ->assertSee('aria-label="Tingkat 4 dari 5"', false)
        ->assertDontSeeText(SkillGroup::Bahasa->label());
});

it('menampilkan tombol unduh CV hanya bila ada CV aktif', function () {
    Storage::fake('local');

    $this->get(route('tentang'))->assertDontSee('href="'.route('cv.unduh').'"', false);

    app(CvService::class)->store(UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n%%EOF\n"));

    $this->get(route('tentang'))
        ->assertSee('href="'.route('cv.unduh').'"', false)
        ->assertSeeText('Unduh CV');
});

it('menandai menu Tentang aktif', function () {
    $this->get(route('tentang'))->assertSee('href="'.route('tentang').'" aria-current="page"', false);
});
