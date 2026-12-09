<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * @extends TaxonomyController<Category>
 */
final class CategoryController extends TaxonomyController
{
    protected function model(): string
    {
        return Category::class;
    }

    protected function jenis(): array
    {
        return ['tunggal' => 'kategori', 'jamak' => 'Kategori', 'route' => 'admin.kategori', 'maks' => 60];
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        return $this->simpanBaru($request);
    }

    public function edit(Category $category): View
    {
        return $this->formUbah($category);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        return $this->simpanUbah($request, $category);
    }

    /**
     * Kategori yang masih dipakai artikel tidak dihapus (FK juga `restrict`).
     */
    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $dipakai = $category->posts()->count();
        if ($dipakai > 0) {
            return back()->with('peringatan', "Kategori \"{$category->name}\" masih dipakai {$dipakai} artikel. Pindahkan artikel ke kategori lain sebelum menghapus.");
        }

        $category->delete();

        return to_route('admin.kategori.index')->with('sukses', "Kategori \"{$category->name}\" dihapus.");
    }
}
