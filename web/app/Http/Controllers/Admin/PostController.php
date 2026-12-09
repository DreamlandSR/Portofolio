<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Services\Exceptions\MediaUploadFailed;
use App\Services\MarkdownRenderer;
use App\Services\MediaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class PostController extends Controller
{
    public function __construct(
        private readonly MarkdownRenderer $markdown,
        private readonly MediaService $media,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Post::class);

        return view('admin.posts.index', [
            'daftar' => Post::query()->with('category')->latest('id')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Post::class);

        return view('admin.posts.create', $this->dataForm(new Post));
    }

    public function store(PostRequest $request): RedirectResponse
    {
        Gate::authorize('create', Post::class);

        return $this->simpan(new Post, $request, 'Artikel "%s" ditambahkan.');
    }

    public function edit(Post $post): View
    {
        Gate::authorize('update', $post);

        $post->load(['tags', 'cover']);

        return view('admin.posts.edit', $this->dataForm($post));
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        Gate::authorize('update', $post);

        return $this->simpan($post, $request, 'Artikel "%s" diperbarui.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        DB::transaction(function () use ($post): void {
            $this->media->deleteAllFor($post);
            $post->delete();
        });

        return to_route('admin.artikel.index')->with('sukses', "Artikel \"{$post->title}\" dihapus.");
    }

    /**
     * Sampul dioptimasi di service lebih dulu; bila gagal, tidak ada yang disimpan.
     */
    private function simpan(Post $artikel, PostRequest $request, string $pesan): RedirectResponse
    {
        $sampul = $request->file('cover');
        $alt = (string) $request->validated('cover_alt');

        try {
            $sampulTeroptimasi = $sampul !== null ? $this->media->optimize($sampul, MediaCollection::Cover) : null;
        } catch (MediaUploadFailed $e) {
            return back()->withInput()->withErrors(['cover' => $e->getMessage()]);
        }

        DB::transaction(function () use ($artikel, $request, $sampulTeroptimasi, $alt): void {
            $artikel->fill($request->safe()->except(['tags', 'cover', 'cover_alt']));
            $artikel->body_html = $this->markdown->render($artikel->body_md);
            $artikel->reading_minutes = $this->markdown->readingMinutes($artikel->body_md);
            $artikel->save();
            $artikel->tags()->sync($request->validated('tags', []));

            if ($sampulTeroptimasi !== null) {
                $this->media->attach($artikel, MediaCollection::Cover, $sampulTeroptimasi, $alt, replace: true);
            } elseif ($alt !== '') {
                $artikel->cover()->first()?->update(['alt' => $alt]);
            }
        });

        return to_route('admin.artikel.edit', $artikel)->with('sukses', sprintf($pesan, $artikel->title));
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Post $artikel): array
    {
        return [
            'artikel' => $artikel,
            'kategori' => Category::query()->orderBy('name')->get(['id', 'name']),
            'tag' => Tag::query()->orderBy('name')->get(['id', 'name']),
            'sampulMaksMb' => PostRequest::SAMPUL_MAKS_KB / 1024,
        ];
    }
}
