<?php

use App\Enums\SkillGroup;
use App\Models\Skill;
use App\Models\User;

function dataKeahlian(array $ganti = []): array
{
    return array_merge([
        'name' => 'Pengujian API',
        'slug' => '',
        'group' => SkillGroup::Testing->value,
        'level' => '4',
        'is_primary' => '1',
        'sort_order' => '10',
    ], $ganti);
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

it('menampilkan daftar keahlian per kelompok', function () {
    Skill::factory()->create(['name' => 'Postman', 'group' => SkillGroup::Tools]);
    Skill::factory()->create(['name' => 'Selenium', 'group' => SkillGroup::Testing]);

    $this->actingAs($this->admin)->get(route('admin.keahlian.index'))
        ->assertOk()
        ->assertSeeText(['Postman', 'Selenium'])
        ->assertSeeText(SkillGroup::Tools->label());
});

it('menampilkan pesan bila belum ada keahlian', function () {
    $this->actingAs($this->admin)->get(route('admin.keahlian.index'))
        ->assertOk()
        ->assertSeeText('Belum ada keahlian.');
});

it('menampilkan form tambah', function () {
    $this->actingAs($this->admin)->get(route('admin.keahlian.create'))
        ->assertOk()
        ->assertSee('action="'.route('admin.keahlian.store').'"', false);
});

it('menambah keahlian dan membuat slug dari nama', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.keahlian.store'), dataKeahlian())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.keahlian.index'))
        ->assertSessionHas('sukses');

    $keahlian = Skill::query()->sole();
    expect($keahlian->slug)->toBe('pengujian-api')
        ->and($keahlian->group)->toBe(SkillGroup::Testing)
        ->and($keahlian->level)->toBe(4)
        ->and($keahlian->is_primary)->toBeTrue()
        ->and($keahlian->sort_order)->toBe(10);
});

it('menyimpan level kosong dan non-utama', function () {
    $data = dataKeahlian(['level' => '']);
    unset($data['is_primary']);

    $this->actingAs($this->admin)->post(route('admin.keahlian.store'), $data)->assertSessionHasNoErrors();

    $keahlian = Skill::query()->sole();
    expect($keahlian->level)->toBeNull()
        ->and($keahlian->is_primary)->toBeFalse();
});

it('menolak input keahlian yang tidak valid', function (array $ganti, string $field) {
    Skill::factory()->create(['slug' => 'sudah-ada']);

    $this->actingAs($this->admin)
        ->post(route('admin.keahlian.store'), dataKeahlian($ganti))
        ->assertSessionHasErrors($field);

    expect(Skill::query()->count())->toBe(1);
})->with([
    'nama kosong' => [['name' => ''], 'name'],
    'nama terlalu panjang' => [['name' => str_repeat('a', 81)], 'name'],
    'slug duplikat' => [['slug' => 'sudah-ada'], 'slug'],
    'slug dari nama duplikat' => [['name' => 'Sudah Ada'], 'slug'],
    'slug format salah' => [['slug' => 'Bukan Slug!'], 'slug'],
    'kelompok tidak dikenal' => [['group' => 'sihir'], 'group'],
    'level 0' => [['level' => '0'], 'level'],
    'level 6' => [['level' => '6'], 'level'],
    'urutan negatif' => [['sort_order' => '-1'], 'sort_order'],
]);

it('menampilkan form ubah berisi nilai keahlian', function () {
    $keahlian = Skill::factory()->create(['name' => 'Jira']);

    $this->actingAs($this->admin)->get(route('admin.keahlian.edit', $keahlian))
        ->assertOk()
        ->assertSee('value="Jira"', false);
});

it('mengubah keahlian dan mempertahankan slug miliknya sendiri', function () {
    $keahlian = Skill::factory()->create(['name' => 'Jira', 'slug' => 'jira']);

    $this->actingAs($this->admin)
        ->put(route('admin.keahlian.update', $keahlian), dataKeahlian(['name' => 'Jira Software', 'slug' => 'jira']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.keahlian.index'));

    expect($keahlian->fresh()?->name)->toBe('Jira Software')
        ->and($keahlian->fresh()?->slug)->toBe('jira');
});

it('menolak slug milik keahlian lain saat mengubah', function () {
    Skill::factory()->create(['slug' => 'postman']);
    $keahlian = Skill::factory()->create(['slug' => 'jira']);

    $this->actingAs($this->admin)
        ->put(route('admin.keahlian.update', $keahlian), dataKeahlian(['slug' => 'postman']))
        ->assertSessionHasErrors('slug');
});

it('menghapus keahlian', function () {
    $keahlian = Skill::factory()->create();

    $this->actingAs($this->admin)
        ->delete(route('admin.keahlian.destroy', $keahlian))
        ->assertRedirect(route('admin.keahlian.index'))
        ->assertSessionHas('sukses');

    expect(Skill::query()->count())->toBe(0);
});

it('menampilkan pesan validasi berbahasa Indonesia', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.keahlian.store'), dataKeahlian(['level' => '6', 'group' => 'sihir']))
        ->assertSessionHasErrors([
            'level' => 'Tingkat harus bernilai antara 1 dan 5.',
            'group' => 'Kelompok yang dipilih tidak valid.',
        ]);
});
