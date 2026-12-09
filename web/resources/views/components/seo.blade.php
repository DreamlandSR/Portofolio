@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'robots' => null,
    'image' => null,
    'imageAlt' => null,
    'imageWidth' => null,
    'imageHeight' => null,
    'type' => 'website',
    'publishedTime' => null,
    'jsonLd' => [],
    // false untuk halaman yang tidak untuk dibagikan (admin, login): tanpa OG/Twitter/JSON-LD.
    'social' => true,
])
@php
    $namaSitus = config('app.name');
    $deskripsi = $description ?? config('portofolio.deskripsi_default');
    // Halaman daftar ke-2 dst. mendapat title & description sendiri (tidak duplikat dengan halaman 1).
    $halaman = max(1, request()->integer('page', 1));
    if ($title && $halaman > 1) {
        $title .= " — Halaman {$halaman}";
        $deskripsi = rtrim($deskripsi, '.')." (halaman {$halaman}).";
    }
    $judul = $title ? $title.' · '.$namaSitus : $namaSitus;
    // url()->current() tidak menyertakan query string, jadi parameter pelacak tidak masuk canonical.
    $kanonik = $canonical ?? url()->current();

    // Gambar default 1200×630 untuk halaman tanpa gambar sendiri.
    $gambar = $image ?? asset('og-default.png');
    $gambarAlt = $image ? ($imageAlt ?? $judul) : $namaSitus.' — '.config('portofolio.deskripsi_default');
    $lebar = $image ? $imageWidth : 1200;
    $tinggi = $image ? $imageHeight : 630;
@endphp
<title>{{ $judul }}</title>
<meta name="description" content="{{ $deskripsi }}">
<link rel="canonical" href="{{ $kanonik }}">
@if ($robots)
    <meta name="robots" content="{{ $robots }}">
@endif

@if ($social)
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="{{ $namaSitus }}">
<meta property="og:locale" content="id_ID">
<meta property="og:title" content="{{ $judul }}">
<meta property="og:description" content="{{ $deskripsi }}">
<meta property="og:url" content="{{ $kanonik }}">
<meta property="og:image" content="{{ $gambar }}">
<meta property="og:image:alt" content="{{ $gambarAlt }}">
@if ($lebar && $tinggi)
    <meta property="og:image:width" content="{{ $lebar }}">
    <meta property="og:image:height" content="{{ $tinggi }}">
@endif
@if ($publishedTime)
    <meta property="article:published_time" content="{{ $publishedTime }}">
@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $judul }}">
<meta name="twitter:description" content="{{ $deskripsi }}">
<meta name="twitter:image" content="{{ $gambar }}">
<meta name="twitter:image:alt" content="{{ $gambarAlt }}">

@foreach ($jsonLd as $data)
    {{-- JSON_HEX_* membuat "</script>" di data tidak bisa menutup tag ini. --}}
    <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
@endforeach
@endif
