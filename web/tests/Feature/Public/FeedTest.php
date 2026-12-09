<?php

use App\Models\Category;
use App\Models\Post;
use Illuminate\Support\Carbon;

function feedXml(): SimpleXMLElement
{
    $respons = test()->get(route('feed'))->assertOk();
    $isi = (string) $respons->getContent();

    expect($respons->headers->get('Content-Type'))->toStartWith('application/rss+xml')
        ->and($isi)->toStartWith('<?xml version="1.0" encoding="UTF-8"?>');

    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($isi);
    expect($xml)->not->toBeFalse('XML harus valid: '.json_encode(array_map(fn ($e) => trim($e->message), libxml_get_errors())));
    libxml_clear_errors();

    return $xml;
}

it('menghasilkan RSS 2.0 valid dengan channel lengkap walau belum ada artikel', function () {
    $xml = feedXml();

    expect((string) $xml['version'])->toBe('2.0')
        ->and((string) $xml->channel->title)->toBe(config('app.name').' — Blog')
        ->and((string) $xml->channel->link)->toBe(route('blog.index'))
        ->and((string) $xml->channel->language)->toBe('id')
        ->and($xml->channel->item)->toHaveCount(0);

    $atom = $xml->channel->children('http://www.w3.org/2005/Atom')->link;
    expect((string) $atom->attributes()->href)->toBe(route('feed'))
        ->and((string) $atom->attributes()->rel)->toBe('self');
});

it('berisi 20 artikel terbit terbaru tanpa draf', function () {
    foreach (range(1, 22) as $i) {
        Post::factory()->published()->create(['title' => "Artikel {$i}"])
            ->forceFill(['published_at' => Carbon::parse('2026-01-01')->addDays($i)])->save();
    }
    Post::factory()->create(['title' => 'Draf Rahasia']);

    $xml = feedXml();
    $judul = [];
    foreach ($xml->channel->item as $item) {
        $judul[] = (string) $item->title;
    }

    expect($judul)->toHaveCount(20)
        ->and($judul[0])->toBe('Artikel 22')
        ->and($judul[19])->toBe('Artikel 3')
        ->and($judul)->not->toContain('Draf Rahasia');
});

it('mengisi item dengan link, guid, tanggal RFC 822, kategori, dan ringkasan', function () {
    $kategori = Category::factory()->create(['name' => 'Pengujian']);
    $artikel = Post::factory()->for($kategori)->published()->create(['excerpt' => 'Ringkasan artikel.']);
    $artikel->forceFill(['published_at' => Carbon::parse('2026-12-01 09:30:00', 'UTC')])->save();

    $item = feedXml()->channel->item[0];

    expect((string) $item->link)->toBe(route('blog.show', $artikel))
        ->and((string) $item->guid)->toBe(route('blog.show', $artikel))
        ->and((string) $item->guid['isPermaLink'])->toBe('true')
        ->and((string) $item->pubDate)->toBe('Tue, 01 Dec 2026 09:30:00 +0000')
        ->and((string) $item->category)->toBe('Pengujian')
        ->and((string) $item->description)->toBe('Ringkasan artikel.');
});

it('meng-escape karakter khusus dan membuang karakter kontrol yang tidak sah di XML', function () {
    Post::factory()->published()->create([
        'title' => 'A & B <script>alert("x")</script> \'kutip\''."\x01\x0B",
        'excerpt' => 'Ringkas & <b>tebal</b>'."\x08",
    ]);

    $isi = (string) $this->get(route('feed'))->getContent();
    $item = feedXml()->channel->item[0];

    expect((string) $item->title)->toBe('A & B <script>alert("x")</script> \'kutip\'')
        ->and((string) $item->description)->toBe('Ringkas & <b>tebal</b>')
        ->and($isi)->not->toContain('<script>')
        ->and($isi)->toContain('A &amp; B &lt;script&gt;');
});

it('tidak memuat draf walau jumlah artikel sedikit', function () {
    Post::factory()->published()->create(['title' => 'Sudah Terbit']);
    Post::factory()->create(['title' => 'Masih Draf']);

    $xml = feedXml();

    expect($xml->channel->item)->toHaveCount(1)
        ->and((string) $xml->channel->item[0]->title)->toBe('Sudah Terbit');
});

it('tidak memakai stylesheet XSLT (sudah dihapus/diberi peringatan di browser modern)', function () {
    expect((string) $this->get(route('feed'))->getContent())->not->toContain('xml-stylesheet');
});
