<?php

use App\Models\Education;
use App\Models\User;

function dataPendidikan(array $ganti = []): array
{
    return array_merge([
        'institution' => 'Universitas Contoh',
        'degree' => 'S1 Sistem Informasi',
        'start_year' => '2017',
        'end_year' => '2021',
        'description' => 'Skripsi tentang pengujian perangkat lunak.',
    ], $ganti);
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

it('menampilkan daftar pendidikan terbaru di atas dengan periode', function () {
    Education::factory()->create(['institution' => 'SMK Contoh', 'start_year' => 2014, 'end_year' => 2017]);
    Education::factory()->create(['institution' => 'Universitas Contoh', 'start_year' => 2022, 'end_year' => null]);

    $this->actingAs($this->admin)->get(route('admin.pendidikan.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Universitas Contoh', '2022 – sekarang', 'SMK Contoh', '2014 – 2017']);
});

it('menampilkan pesan bila belum ada pendidikan', function () {
    $this->actingAs($this->admin)->get(route('admin.pendidikan.index'))
        ->assertOk()
        ->assertSeeText('Belum ada pendidikan.');
});

it('menampilkan form tambah', function () {
    $this->actingAs($this->admin)->get(route('admin.pendidikan.create'))
        ->assertOk()
        ->assertSee('action="'.route('admin.pendidikan.store').'"', false);
});

it('menambah pendidikan', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pendidikan.store'), dataPendidikan())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pendidikan.index'))
        ->assertSessionHas('sukses');

    $pendidikan = Education::query()->sole();
    expect($pendidikan->start_year)->toBe(2017)
        ->and($pendidikan->end_year)->toBe(2021)
        ->and($pendidikan->degree)->toBe('S1 Sistem Informasi');
});

it('menyimpan tahun selesai kosong sebagai masih berlangsung', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pendidikan.store'), dataPendidikan(['end_year' => '', 'description' => '']))
        ->assertSessionHasNoErrors();

    expect(Education::query()->sole()->end_year)->toBeNull();
});

it('menolak input pendidikan yang tidak valid', function (array $ganti, string $field) {
    $this->actingAs($this->admin)
        ->post(route('admin.pendidikan.store'), dataPendidikan($ganti))
        ->assertSessionHasErrors($field);

    expect(Education::query()->count())->toBe(0);
})->with([
    'institusi kosong' => [['institution' => ''], 'institution'],
    'gelar kosong' => [['degree' => ''], 'degree'],
    'tahun mulai kosong' => [['start_year' => ''], 'start_year'],
    'tahun mulai bukan angka' => [['start_year' => 'dua ribu'], 'start_year'],
    'tahun mulai terlalu lama' => [['start_year' => '1949'], 'start_year'],
    'tahun mulai di masa depan' => [['start_year' => (string) (now()->year + 2), 'end_year' => ''], 'start_year'],
    'selesai sebelum mulai' => [['start_year' => '2020', 'end_year' => '2019'], 'end_year'],
    'deskripsi terlalu panjang' => [['description' => str_repeat('a', 2001)], 'description'],
]);

it('menerima tahun selesai sama dengan tahun mulai', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pendidikan.store'), dataPendidikan(['start_year' => '2020', 'end_year' => '2020']))
        ->assertSessionHasNoErrors();
});

it('menampilkan form ubah berisi nilai pendidikan', function () {
    $pendidikan = Education::factory()->create(['institution' => 'Politeknik Contoh']);

    $this->actingAs($this->admin)->get(route('admin.pendidikan.edit', $pendidikan))
        ->assertOk()
        ->assertSee('value="Politeknik Contoh"', false);
});

it('mengubah pendidikan', function () {
    $pendidikan = Education::factory()->create(['end_year' => 2020]);

    $this->actingAs($this->admin)
        ->put(route('admin.pendidikan.update', $pendidikan), dataPendidikan(['degree' => 'D3 Teknik Komputer', 'end_year' => '']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pendidikan.index'));

    $pendidikan->refresh();
    expect($pendidikan->degree)->toBe('D3 Teknik Komputer')
        ->and($pendidikan->end_year)->toBeNull();
});

it('menghapus pendidikan', function () {
    $pendidikan = Education::factory()->create();

    $this->actingAs($this->admin)
        ->delete(route('admin.pendidikan.destroy', $pendidikan))
        ->assertRedirect(route('admin.pendidikan.index'))
        ->assertSessionHas('sukses');

    expect(Education::query()->count())->toBe(0);
});

it('menampilkan pesan validasi tahun berbahasa Indonesia', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pendidikan.store'), dataPendidikan(['start_year' => '1949']))
        ->assertSessionHasErrors(['start_year' => 'Tahun mulai harus bernilai antara 1950 dan '.(now()->year + 1).'.']);

    $this->actingAs($this->admin)
        ->post(route('admin.pendidikan.store'), dataPendidikan(['start_year' => '2020', 'end_year' => '2019']))
        ->assertSessionHasErrors(['end_year' => 'Tahun selesai tidak boleh sebelum tahun mulai.']);
});
