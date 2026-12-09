<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Response;

final class FeedController extends Controller
{
    public const JUMLAH = 20;

    /**
     * RSS 2.0 berisi artikel terbit terbaru.
     *
     * Sengaja tanpa stylesheet XSLT: Chrome 158 sudah menghapus XSLT (menampilkan pesan
     * galat) dan Edge menampilkan banner peringatan. Penjelasan untuk manusia ada di
     * halaman /blog/rss.
     */
    public function __invoke(): Response
    {
        $artikel = Post::query()
            ->published()
            ->with('category')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(self::JUMLAH)
            ->get();

        return response()
            ->view('feeds.rss', ['artikel' => $artikel, 'xml' => self::bersih(...)])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    /**
     * Membuang karakter yang tidak sah di XML 1.0 (escape dilakukan Blade `{{ }}`).
     */
    public static function bersih(?string $teks): string
    {
        return (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $teks);
    }
}
