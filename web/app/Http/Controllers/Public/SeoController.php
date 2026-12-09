<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Project;
use App\Models\Tag;
use Illuminate\Http\Response;

final class SeoController extends Controller
{
    /**
     * Halaman statis + proyek, artikel, kategori, dan tag yang terbit (tanpa draf).
     */
    public function sitemap(): Response
    {
        return response()
            ->view('feeds.sitemap', [
                'statis' => ['beranda', 'tentang', 'proyek.index', 'blog.index', 'blog.rss', 'kontak', 'privasi'],
                'proyek' => Project::query()->published()->orderBy('id')->get(['id', 'slug', 'updated_at']),
                'artikel' => Post::query()->published()->orderBy('id')->get(['id', 'slug', 'updated_at']),
                'kategori' => Category::query()->whereHas('posts', fn ($q) => $q->published())->orderBy('id')->get(['id', 'slug']),
                'tag' => Tag::query()->whereHas('posts', fn ($q) => $q->published())->orderBy('id')->get(['id', 'slug']),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * URL sitemap mengikuti APP_URL (karena itu bukan file statis di public/).
     */
    public function robots(): Response
    {
        $isi = implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            '',
            'Sitemap: '.rtrim((string) config('app.url'), '/').'/sitemap.xml',
            '',
        ]);

        return response($isi)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
