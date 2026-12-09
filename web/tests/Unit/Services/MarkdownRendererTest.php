<?php

use App\Services\MarkdownRenderer;

function render(string $markdown): string
{
    return (new MarkdownRenderer)->render($markdown);
}

it('merender Markdown dasar dan GFM', function () {
    $html = render("# Judul\n\n**tebal** dan ~~coret~~\n\n| a | b |\n|---|---|\n| 1 | 2 |");

    expect($html)
        ->toContain('<h1>Judul</h1>')
        ->toContain('<strong>tebal</strong>')
        ->toContain('<del>coret</del>')
        ->toContain('<table>');
});

it('membuang HTML mentah', function (string $markdown, string $terlarang) {
    expect(render($markdown))->not->toContain($terlarang);
})->with([
    'script' => ['halo <script>alert(1)</script>', '<script'],
    'img onerror' => ['<img src=x onerror="alert(1)">', 'onerror'],
    'iframe' => ['<iframe src="https://contoh.test"></iframe>', '<iframe'],
    'svg onload' => ['<svg onload="alert(1)"></svg>', 'onload'],
]);

it('menolak tautan dan gambar dengan skema berbahaya', function (string $markdown) {
    expect(render($markdown))->not->toMatch('/(href|src)="\s*(javascript|vbscript|data:text)/i');
})->with([
    '[klik](javascript:alert(1))',
    '[klik](JaVaScRiPt:alert(1))',
    '[klik](vbscript:msgbox(1))',
    '[klik](data:text/html;base64,PHNjcmlwdD4=)',
    '![gambar](javascript:alert(1))',
    '<javascript:alert(1)>',
]);

it('mempertahankan tautan https biasa', function () {
    expect(render('[GitHub](https://github.com/contoh)'))
        ->toContain('<a href="https://github.com/contoh">GitHub</a>');
});

it('memberi highlight sintaks pada blok kode berbahasa', function () {
    $html = render("```php\n\$nilai = 1; // komentar\n```");

    expect($html)
        ->toContain('<pre')
        ->toContain('class="hl-variable"')
        ->toContain('class="hl-comment"');
});

it('meng-escape isi blok kode', function () {
    $html = render("```html\n<script>alert(1)</script>\n```\n\n```\n<img onerror=x>\n```");

    expect($html)
        ->not->toContain('<script')
        ->not->toContain('<img')
        ->toContain('&lt;img onerror=x&gt;');
});

it('tidak membiarkan info bahasa blok kode menyuntikkan atribut', function () {
    $html = render("```\" onmouseover=\"alert(1)\n kode\n```");

    expect($html)->not->toContain('onmouseover="');
});

it('mengembalikan string kosong untuk input kosong', function () {
    expect(render(''))->toBe('')
        ->and(render("  \n "))->toBe('');
});

it('menghitung waktu baca 200 kata per menit, minimal 1 menit', function (string $markdown, int $menit) {
    expect((new MarkdownRenderer)->readingMinutes($markdown))->toBe($menit);
})->with([
    'kosong' => ['', 1],
    'pendek' => ['Halo dunia.', 1],
    '200 kata' => [str_repeat('kata ', 200), 1],
    '201 kata' => [str_repeat('kata ', 201), 2],
    'abaikan sintaks markdown' => ['## '.str_repeat('**kata** ', 400), 2],
]);
