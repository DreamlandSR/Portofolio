<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\QueryException;

beforeEach(function () {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

describe('kategori', function () {
    it('menampilkan daftar kategori dengan jumlah artikel', function () {
        $kategori = Category::factory()->create(['name' => 'Pengujian']);
        Post::factory()->count(2)->for($kategori)->create();

        $this->actingAs($this->admin)->get(route('admin.kategori.index'))
            ->assertOk()
            ->assertSeeText(['Pengujian', '2 artikel']);
    });

    it('menambah kategori dengan slug otomatis', function () {
        $this->actingAs($this->admin)
            ->post(route('admin.kategori.store'), ['name' => 'Otomasi Pengujian', 'slug' => ''])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.kategori.index'));

        expect(Category::query()->sole()->slug)->toBe('otomasi-pengujian');
    });

    it('menolak nama kosong dan slug duplikat', function (array $data, string $field) {
        Category::factory()->create(['slug' => 'sudah-ada']);

        $this->actingAs($this->admin)->post(route('admin.kategori.store'), $data)->assertSessionHasErrors($field);
    })->with([
        'nama kosong' => [['name' => '', 'slug' => 'x'], 'name'],
        'slug duplikat' => [['name' => 'Baru', 'slug' => 'sudah-ada'], 'slug'],
        'slug dari nama duplikat' => [['name' => 'Sudah Ada', 'slug' => ''], 'slug'],
    ]);

    it('mengubah kategori dan mempertahankan slug sendiri', function () {
        $kategori = Category::factory()->create(['slug' => 'pengujian']);

        $this->actingAs($this->admin)
            ->put(route('admin.kategori.update', $kategori), ['name' => 'Pengujian Lanjut', 'slug' => 'pengujian'])
            ->assertSessionHasNoErrors();

        expect($kategori->fresh()?->name)->toBe('Pengujian Lanjut');
    });

    it('menghapus kategori yang tidak dipakai', function () {
        $kategori = Category::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.kategori.destroy', $kategori))
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('sukses');

        expect(Category::query()->count())->toBe(0);
    });

    it('menolak menghapus kategori yang masih dipakai dengan pesan jelas', function () {
        $kategori = Category::factory()->create(['name' => 'Dipakai']);
        Post::factory()->count(3)->for($kategori)->create();

        $this->actingAs($this->admin)
            ->from(route('admin.kategori.index'))
            ->delete(route('admin.kategori.destroy', $kategori))
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('peringatan', 'Kategori "Dipakai" masih dipakai 3 artikel. Pindahkan artikel ke kategori lain sebelum menghapus.');

        expect(Category::query()->count())->toBe(1);
    });

    it('menjaga kategori terpakai juga di level database', function () {
        $kategori = Category::factory()->create();
        Post::factory()->for($kategori)->create();

        expect(fn () => $kategori->delete())->toThrow(QueryException::class);
    });
});

describe('tag', function () {
    it('menambah, mengubah, dan menampilkan tag', function () {
        $this->actingAs($this->admin)
            ->post(route('admin.tag.store'), ['name' => 'Laravel Dusk', 'slug' => ''])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.tag.index'));
        $tag = Tag::query()->sole();
        expect($tag->slug)->toBe('laravel-dusk');

        $this->actingAs($this->admin)->put(route('admin.tag.update', $tag), ['name' => 'Dusk', 'slug' => 'dusk'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->get(route('admin.tag.index'))->assertOk()->assertSeeText('Dusk');
    });

    it('menghapus tag yang dipakai dan melepasnya dari artikel', function () {
        $tag = Tag::factory()->create();
        $artikel = Post::factory()->create();
        $artikel->tags()->attach($tag);

        $this->actingAs($this->admin)->delete(route('admin.tag.destroy', $tag))->assertSessionHas('sukses');

        expect(Tag::query()->count())->toBe(0)
            ->and($artikel->tags()->count())->toBe(0);
    });
});
