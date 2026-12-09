<?php

namespace App\Services;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use Tempest\Highlight\CommonMark\CodeBlockRenderer;

/**
 * SATU-SATUNYA jalur Markdown → HTML (web/AGENTS.md). HTML mentah dibuang dan
 * tautan berskema berbahaya (javascript:, vbscript:, data: non-gambar) dihapus,
 * sehingga hasilnya aman ditampilkan dengan `{!! !!}` dari kolom `*_html`.
 * Blok kode ber-bahasa diberi highlight sintaks di server (kelas `hl-*`, lihat app.css).
 */
final class MarkdownRenderer
{
    private readonly MarkdownConverter $converter;

    public function __construct()
    {
        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);

        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $environment->addRenderer(FencedCode::class, new CodeBlockRenderer, 10);

        $this->converter = new MarkdownConverter($environment);
    }

    /** Kecepatan baca rata-rata (kata per menit). */
    public const KATA_PER_MENIT = 200;

    public function render(string $markdown): string
    {
        if (trim($markdown) === '') {
            return '';
        }

        return trim($this->converter->convert($markdown)->getContent());
    }

    /**
     * Perkiraan waktu baca (menit, minimal 1) dari teks hasil render, tanpa sintaks Markdown.
     */
    public function readingMinutes(string $markdown): int
    {
        $teks = trim(html_entity_decode(strip_tags($this->render($markdown))));
        $kata = $teks === '' ? 0 : count(preg_split('/\s+/u', $teks) ?: []);

        return max(1, (int) ceil($kata / self::KATA_PER_MENIT));
    }
}
