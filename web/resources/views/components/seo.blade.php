@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'robots' => null,
])
@php
    $namaSitus = config('app.name');
    $judul = $title ? $title.' · '.$namaSitus : $namaSitus;
    $deskripsi = $description ?? config('portofolio.deskripsi_default');
    // url()->current() tidak menyertakan query string, jadi parameter pelacak tidak masuk canonical.
    $kanonik = $canonical ?? url()->current();
@endphp
<title>{{ $judul }}</title>
<meta name="description" content="{{ $deskripsi }}">
<link rel="canonical" href="{{ $kanonik }}">
@if ($robots)
    <meta name="robots" content="{{ $robots }}">
@endif
