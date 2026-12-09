<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Profile;
use App\Models\Tag;
use App\Services\StructuredData;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

final class BlogController extends Controller
{
    public const PER_HALAMAN = 10;

    public function index(): View
    {
        return view('public.blog.index', [
            'judul' => 'Blog',
            'deskripsi' => 'Tulisan seputar Quality Assurance, pengujian perangkat lunak, dan IT Support.',
            'daftar' => $this->daftar(Post::query()),
            'rute' => fn (int $halaman): string => route('blog.index', $halaman > 1 ? ['page' => $halaman] : []),
        ]);
    }

    public function category(Category $category): View
    {
        return view('public.blog.index', [
            'judul' => "Kategori: {$category->name}",
            'deskripsi' => "Artikel dalam kategori {$category->name}.",
            'daftar' => $this->daftar($category->posts()->getQuery()),
            'rute' => fn (int $halaman): string => route('blog.kategori', [$category, ...($halaman > 1 ? ['page' => $halaman] : [])]),
        ]);
    }

    public function tag(Tag $tag): View
    {
        return view('public.blog.index', [
            'judul' => "Tag: {$tag->name}",
            'deskripsi' => "Artikel dengan tag {$tag->name}.",
            'daftar' => $this->daftar(Post::query()->whereHas('tags', fn (Builder $q) => $q->whereKey($tag->id))),
            'rute' => fn (int $halaman): string => route('blog.tag', [$tag, ...($halaman > 1 ? ['page' => $halaman] : [])]),
        ]);
    }

    public function show(Post $post, StructuredData $data): View
    {
        abort_unless($post->isPublished(), 404);

        $post->load(['category', 'tags' => fn ($q) => $q->orderBy('name'), 'cover']);

        return view('public.blog.show', [
            'artikel' => $post,
            'jsonLd' => [$data->blogPosting($post, Profile::query()->first())],
        ]);
    }

    /**
     * Artikel terbit, terbaru dulu.
     *
     * @param  Builder<Post>  $query
     * @return LengthAwarePaginator<int, Post>
     */
    private function daftar(Builder $query): LengthAwarePaginator
    {
        return $query->published()
            ->with(['category', 'tags' => fn ($q) => $q->orderBy('name')])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN);
    }
}
