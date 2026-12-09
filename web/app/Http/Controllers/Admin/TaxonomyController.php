<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TaxonomyRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Dasar CRUD kategori & tag (satu set view: admin/taxonomies).
 *
 * @template TModel of Model
 */
abstract class TaxonomyController extends Controller
{
    /**
     * @return class-string<TModel>
     */
    abstract protected function model(): string;

    /**
     * @return array{tunggal: string, jamak: string, route: string, maks: int}
     */
    abstract protected function jenis(): array;

    public function index(): View
    {
        Gate::authorize('viewAny', $this->model());

        return view('admin.taxonomies.index', [
            'jenis' => $this->jenis(),
            'daftar' => $this->model()::query()->withCount('posts')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', $this->model());

        return view('admin.taxonomies.form', ['jenis' => $this->jenis(), 'item' => new ($this->model())]);
    }

    protected function simpanBaru(TaxonomyRequest $request): RedirectResponse
    {
        Gate::authorize('create', $this->model());

        $item = $this->model()::query()->create($request->validated());

        return to_route($this->jenis()['route'].'.index')
            ->with('sukses', ucfirst($this->jenis()['tunggal'])." \"{$item->getAttribute('name')}\" ditambahkan.");
    }

    /**
     * @param  TModel  $item
     */
    protected function formUbah(Model $item): View
    {
        Gate::authorize('update', $item);

        return view('admin.taxonomies.form', ['jenis' => $this->jenis(), 'item' => $item]);
    }

    /**
     * @param  TModel  $item
     */
    protected function simpanUbah(TaxonomyRequest $request, Model $item): RedirectResponse
    {
        Gate::authorize('update', $item);

        $item->update($request->validated());

        return to_route($this->jenis()['route'].'.index')
            ->with('sukses', ucfirst($this->jenis()['tunggal'])." \"{$item->getAttribute('name')}\" diperbarui.");
    }
}
