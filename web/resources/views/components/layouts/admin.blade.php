@props(['title'])
@php
    $menu = [
        ['label' => 'Dasbor', 'route' => 'admin.dasbor', 'aktif' => 'admin.dasbor'],
        ['label' => 'Pesan', 'route' => 'admin.pesan.index', 'aktif' => 'admin.pesan.*', 'jumlah' => $pesanBelumDibaca ?? 0],
        ['label' => 'Proyek', 'route' => 'admin.proyek.index', 'aktif' => 'admin.proyek.*'],
        ['label' => 'Blog', 'route' => 'admin.artikel.index', 'aktif' => ['admin.artikel.*', 'admin.kategori.*', 'admin.tag.*']],
        ['label' => 'Profil', 'route' => 'admin.profil.edit', 'aktif' => 'admin.profil.*'],
        ['label' => 'Keahlian', 'route' => 'admin.keahlian.index', 'aktif' => 'admin.keahlian.*'],
        ['label' => 'Pengalaman', 'route' => 'admin.pengalaman.index', 'aktif' => 'admin.pengalaman.*'],
        ['label' => 'Pendidikan', 'route' => 'admin.pendidikan.index', 'aktif' => 'admin.pendidikan.*'],
        ['label' => 'CV', 'route' => 'admin.cv.index', 'aktif' => 'admin.cv.*'],
        ['label' => 'Keamanan', 'route' => 'admin.keamanan', 'aktif' => 'admin.keamanan*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <x-seo :title="$title.' · Admin'" robots="noindex, nofollow" :social="false" />
        <x-theme-script />
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-surface-muted font-sans text-ink antialiased">
        <a href="#konten" class="sr-only rounded-md bg-accent px-4 py-2 font-medium text-on-accent focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50">
            Lewati ke konten utama
        </a>

        <div class="md:flex">
            <header class="border-b border-line bg-surface md:sticky md:top-0 md:flex md:h-screen md:w-60 md:shrink-0 md:flex-col md:border-b-0 md:border-r">
                <div class="flex items-center justify-between gap-2 px-4 py-3">
                    <a href="{{ route('admin.dasbor') }}" class="inline-flex min-h-11 items-center rounded-md font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                        Admin {{ config('app.name') }}
                    </a>
                    <x-theme-toggle />
                </div>

                <nav aria-label="Menu admin" class="overflow-x-auto px-2 pb-2 md:flex-1 md:pb-0">
                    <ul class="flex gap-1 md:flex-col">
                        @foreach ($menu as $item)
                            <li>
                                <a
                                    href="{{ route($item['route']) }}"@if (request()->routeIs($item['aktif'])) aria-current="page"@endif
                                    class="flex min-h-11 items-center whitespace-nowrap rounded-md px-3 text-muted hover:bg-surface-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent aria-[current=page]:bg-surface-muted aria-[current=page]:font-semibold aria-[current=page]:text-ink"
                                >
                                    {{ $item['label'] }}
                                    @if (($item['jumlah'] ?? 0) > 0)
                                        <span class="ms-2 rounded-full bg-accent px-2 text-xs font-semibold text-on-accent md:ms-auto"><span data-jumlah-belum-dibaca>{{ $item['jumlah'] }}</span><span class="sr-only"> ({{ $item['jumlah'] }} pesan belum dibaca)</span></span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="flex items-center justify-between gap-2 border-t border-line px-4 py-3 text-sm">
                    <span class="truncate text-muted">{{ auth()->user()?->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-md px-3 font-medium hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <main id="konten" tabindex="-1" class="min-w-0 flex-1 px-4 py-8 focus:outline-none sm:px-8">
                <div class="mx-auto max-w-4xl">
                    <h1 class="text-2xl font-bold tracking-tight">{{ $title }}</h1>
                    <x-admin.flash class="mt-6" />
                    <div class="mt-6">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
