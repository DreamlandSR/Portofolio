<?php

use App\Models\Experience;
use App\Models\User;

function dataPengalaman(array $ganti = []): array
{
    return array_merge([
        'position' => 'QA Engineer',
        'organization' => 'PT Contoh Sejahtera',
        'location' => 'Jakarta',
        'started_on' => '2024-01-15',
        'ended_on' => '2025-06-30',
        'description_md' => "Menguji **API** pembayaran.\n\n- Regresi\n- Otomasi",
    ], $ganti);
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

it('menampilkan daftar pengalaman terbaru di atas dengan periode', function () {
    Experience::factory()->create(['position' => 'Staf IT Support', 'started_on' => '2020-03-01', 'ended_on' => '2022-12-31']);
    Experience::factory()->create(['position' => 'QA Engineer', 'started_on' => '2023-02-01', 'ended_on' => null]);

    $this->actingAs($this->admin)->get(route('admin.pengalaman.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['QA Engineer', 'Feb 2023 – sekarang', 'Staf IT Support', 'Mar 2020 – Des 2022']);
});

it('menampilkan pesan bila belum ada pengalaman', function () {
    $this->actingAs($this->admin)->get(route('admin.pengalaman.index'))
        ->assertOk()
        ->assertSeeText('Belum ada pengalaman.');
});

it('menampilkan form tambah', function () {
    $this->actingAs($this->admin)->get(route('admin.pengalaman.create'))
        ->assertOk()
        ->assertSee('action="'.route('admin.pengalaman.store').'"', false)
        ->assertSee('type="date"', false);
});

it('menambah pengalaman dan merender deskripsi ke HTML', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pengalaman.store'), dataPengalaman())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pengalaman.index'))
        ->assertSessionHas('sukses');

    $pengalaman = Experience::query()->sole();
    expect($pengalaman->started_on->toDateString())->toBe('2024-01-15')
        ->and($pengalaman->ended_on?->toDateString())->toBe('2025-06-30')
        ->and($pengalaman->description_html)->toContain('<strong>API</strong>')
        ->and($pengalaman->description_html)->toContain('<li>Regresi</li>');
});

it('menyimpan tanggal selesai kosong sebagai masih berlangsung', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pengalaman.store'), dataPengalaman(['ended_on' => '']))
        ->assertSessionHasNoErrors();

    $pengalaman = Experience::query()->sole();
    expect($pengalaman->ended_on)->toBeNull()
        ->and($pengalaman->isOngoing())->toBeTrue();
});

it('menerima tanggal selesai sama dengan tanggal mulai', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pengalaman.store'), dataPengalaman(['started_on' => '2024-05-01', 'ended_on' => '2024-05-01']))
        ->assertSessionHasNoErrors();
});

it('membuang HTML berbahaya dan mengabaikan description_html dari request', function () {
    $this->actingAs($this->admin)->post(route('admin.pengalaman.store'), dataPengalaman([
        'description_md' => "<script>alert(1)</script>\n\n[x](javascript:alert(1))",
        'description_html' => '<img src=x onerror=alert(1)>',
    ]));

    expect(Experience::query()->sole()->description_html)
        ->not->toContain('<script')
        ->not->toContain('onerror')
        ->not->toMatch('/href="javascript/i');
});

it('menolak input pengalaman yang tidak valid', function (array $ganti, string $field) {
    $this->actingAs($this->admin)
        ->post(route('admin.pengalaman.store'), dataPengalaman($ganti))
        ->assertSessionHasErrors($field);

    expect(Experience::query()->count())->toBe(0);
})->with([
    'posisi kosong' => [['position' => ''], 'position'],
    'organisasi kosong' => [['organization' => ''], 'organization'],
    'posisi terlalu panjang' => [['position' => str_repeat('a', 121)], 'position'],
    'mulai kosong' => [['started_on' => ''], 'started_on'],
    'mulai bukan tanggal' => [['started_on' => 'kemarin'], 'started_on'],
    'mulai di masa depan' => [['started_on' => now()->addMonth()->toDateString(), 'ended_on' => ''], 'started_on'],
    'selesai sebelum mulai' => [['started_on' => '2024-05-01', 'ended_on' => '2024-04-30'], 'ended_on'],
    'selesai bukan tanggal' => [['ended_on' => '31-31-2024'], 'ended_on'],
]);

it('menampilkan form ubah berisi nilai pengalaman', function () {
    $pengalaman = Experience::factory()->create(['position' => 'Penguji Senior', 'started_on' => '2023-02-01']);

    $this->actingAs($this->admin)->get(route('admin.pengalaman.edit', $pengalaman))
        ->assertOk()
        ->assertSee('value="Penguji Senior"', false)
        ->assertSee('value="2023-02-01"', false);
});

it('mengubah pengalaman dan merender ulang deskripsi', function () {
    $pengalaman = Experience::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('admin.pengalaman.update', $pengalaman), dataPengalaman(['description_md' => '*baru*', 'ended_on' => '']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pengalaman.index'));

    $pengalaman->refresh();
    expect($pengalaman->description_html)->toBe('<p><em>baru</em></p>')
        ->and($pengalaman->ended_on)->toBeNull();
});

it('menghapus pengalaman', function () {
    $pengalaman = Experience::factory()->create();

    $this->actingAs($this->admin)
        ->delete(route('admin.pengalaman.destroy', $pengalaman))
        ->assertRedirect(route('admin.pengalaman.index'))
        ->assertSessionHas('sukses');

    expect(Experience::query()->count())->toBe(0);
});

it('menampilkan pesan validasi tanggal berbahasa Indonesia', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pengalaman.store'), dataPengalaman(['started_on' => '2024-05-01', 'ended_on' => '2024-04-30']))
        ->assertSessionHasErrors(['ended_on' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);

    $this->actingAs($this->admin)
        ->post(route('admin.pengalaman.store'), dataPengalaman(['started_on' => '01/05/2024']))
        ->assertSessionHasErrors(['started_on' => 'Tanggal mulai harus sesuai format Y-m-d.']);
});
