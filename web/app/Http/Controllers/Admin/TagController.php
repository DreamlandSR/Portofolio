<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\TagRequest;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * @extends TaxonomyController<Tag>
 */
final class TagController extends TaxonomyController
{
    protected function model(): string
    {
        return Tag::class;
    }

    protected function jenis(): array
    {
        return ['tunggal' => 'tag', 'jamak' => 'Tag', 'route' => 'admin.tag', 'maks' => 40];
    }

    public function store(TagRequest $request): RedirectResponse
    {
        return $this->simpanBaru($request);
    }

    public function edit(Tag $tag): View
    {
        return $this->formUbah($tag);
    }

    public function update(TagRequest $request, Tag $tag): RedirectResponse
    {
        return $this->simpanUbah($request, $tag);
    }

    /**
     * Tag boleh dihapus walau dipakai; tautannya ke artikel ikut terhapus (cascade).
     */
    public function destroy(Tag $tag): RedirectResponse
    {
        Gate::authorize('delete', $tag);

        $tag->delete();

        return to_route('admin.tag.index')->with('sukses', "Tag \"{$tag->name}\" dihapus dan dilepas dari artikel.");
    }
}
