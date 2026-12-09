@php
    /** @var \App\Models\Profile|null $profil */
    $nama = $profil?->name ?? config('app.name');
    $intro = filled($profil?->intro) ? $profil->intro : config('portofolio.deskripsi_default');
    $foto = $profil?->photo;
@endphp
<x-layouts.public :description="$intro" :json-ld="$jsonLd">
    <section aria-labelledby="judul-beranda" class="mx-auto max-w-5xl px-4 py-16 sm:py-24">
        <div class="flex flex-col-reverse gap-10 md:flex-row md:items-center md:justify-between">
            <div class="max-w-2xl">
                @if (filled($profil?->headline))
                    <p class="text-sm font-medium uppercase tracking-wide text-accent">{{ $profil->headline }}</p>
                @endif
                <h1 id="judul-beranda" class="mt-3 text-3xl font-bold tracking-tight text-balance sm:text-5xl">{{ $nama }}</h1>
                <p class="mt-4 text-lg text-muted">{{ $intro }}</p>

                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($ajakan)
                        <a href="{{ $ajakan }}" class="inline-flex min-h-11 items-center rounded-md bg-accent px-5 font-medium text-on-accent hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                            Hubungi saya
                        </a>
                    @endif
                    @if ($proyek->isNotEmpty())
                        <a href="{{ route('proyek.index') }}" class="inline-flex min-h-11 items-center rounded-md border border-line px-5 font-medium hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                            Lihat proyek
                        </a>
                    @endif
                </div>
            </div>

            @if ($foto)
                <img
                    src="{{ $foto->url() }}"
                    srcset="{{ $foto->thumbUrl() }} {{ $foto->thumbWidth() }}w, {{ $foto->url() }} {{ $foto->width }}w"
                    sizes="(min-width: 48rem) 16rem, 10rem"
                    alt="{{ $foto->alt }}"
                    width="{{ $foto->width }}" height="{{ $foto->height }}"
                    fetchpriority="high"
                    class="size-40 shrink-0 rounded-full border border-line object-cover md:size-64"
                >
            @endif
        </div>
    </section>

    @if ($keahlian->isNotEmpty())
        <section aria-labelledby="judul-keahlian" class="border-t border-line bg-surface-muted">
            <div class="mx-auto max-w-5xl px-4 py-12 sm:py-16">
                <h2 id="judul-keahlian" class="text-2xl font-bold tracking-tight">Keahlian utama</h2>
                <ul class="mt-6 flex flex-wrap gap-3">
                    @foreach ($keahlian as $item)
                        <li class="rounded-full border border-line bg-surface px-4 py-2 font-medium">{{ $item->name }}</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($proyek->isNotEmpty())
        <section aria-labelledby="judul-unggulan" class="mx-auto max-w-5xl px-4 py-12 sm:py-16">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="judul-unggulan" class="text-2xl font-bold tracking-tight">Proyek unggulan</h2>
                <a href="{{ route('proyek.index') }}" class="font-medium text-accent underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">Semua proyek</a>
            </div>
            <ul class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($proyek as $item)
                    <li class="flex">
                        <x-project-card :proyek="$item" judul-tag="h3" class="w-full" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($ajakan)
        <section aria-labelledby="judul-ajakan" class="border-t border-line">
            <div class="mx-auto max-w-5xl px-4 py-12 text-center sm:py-16">
                <h2 id="judul-ajakan" class="text-2xl font-bold tracking-tight">Ada yang bisa saya bantu?</h2>
                <p class="mt-2 text-muted">Diskusi proyek pengujian, kebutuhan IT support, atau sekadar menyapa.</p>
                <a href="{{ $ajakan }}" class="mt-6 inline-flex min-h-11 items-center rounded-md bg-accent px-5 font-medium text-on-accent hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                    Hubungi saya
                </a>
            </div>
        </section>
    @endif
</x-layouts.public>
