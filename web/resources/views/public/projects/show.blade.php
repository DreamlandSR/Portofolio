@php
    /** @var \App\Models\Project $proyek */
    $hostSitus = parse_url((string) config('app.url'), PHP_URL_HOST);
    $tautan = collect([
        ['label' => 'Lihat demo', 'url' => $proyek->demo_url],
        ['label' => 'Lihat kode', 'url' => $proyek->repo_url],
    ])->filter(fn ($t) => filled($t['url']))
        ->map(fn ($t) => $t + ['eksternal' => parse_url((string) $t['url'], PHP_URL_HOST) !== $hostSitus]);
@endphp
<x-layouts.public
    :title="$proyek->title" :description="$proyek->summary"
    :image="$proyek->cover?->url()" :image-alt="$proyek->cover?->alt" :image-width="$proyek->cover?->width" :image-height="$proyek->cover?->height"
>
    <article class="mx-auto max-w-4xl px-4 py-12 sm:py-16">
        <nav aria-label="Remah roti" class="text-sm">
            <a href="{{ route('proyek.index') }}" class="inline-flex min-h-6 items-center font-medium text-accent underline underline-offset-4">← Semua proyek</a>
        </nav>

        <header class="mt-6">
            <p class="text-sm font-medium text-accent">{{ $proyek->type->label() }}</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">{{ $proyek->title }}</h1>
            <p class="mt-3 text-lg text-muted">{{ $proyek->summary }}</p>

            @if ($tautan->isNotEmpty())
                <ul class="mt-6 flex flex-wrap gap-3">
                    @foreach ($tautan as $t)
                        <li>
                            <a href="{{ $t['url'] }}"@if ($t['eksternal']) target="_blank"@endif rel="noopener noreferrer" class="inline-flex min-h-11 items-center rounded-md border border-line px-4 font-medium hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                {{ $t['label'] }}@if ($t['eksternal'])<span class="sr-only"> (membuka tab baru)</span> <span aria-hidden="true">↗</span>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </header>

        @if ($proyek->screenshots->isNotEmpty())
            <section aria-labelledby="judul-galeri" class="mt-10">
                <h2 id="judul-galeri" class="sr-only">Galeri screenshot</h2>
                <ul class="space-y-6">
                    @foreach ($proyek->screenshots as $media)
                        <li>
                            <img
                                src="{{ $media->url() }}"
                                srcset="{{ $media->thumbUrl() }} {{ $media->thumbWidth() }}w, {{ $media->url() }} {{ $media->width }}w"
                                sizes="(min-width: 56rem) 56rem, 100vw"
                                alt="{{ $media->alt }}"
                                width="{{ $media->width }}" height="{{ $media->height }}"
                                @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                                decoding="async"
                                class="h-auto w-full rounded-xl border border-line"
                            >
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="mt-10 grid gap-10 md:grid-cols-[1fr_16rem]">
            <div>
                @if ($proyek->description_html)
                    <section aria-labelledby="judul-deskripsi">
                        <h2 id="judul-deskripsi" class="text-xl font-semibold">Tentang proyek</h2>
                        {{-- HTML hasil MarkdownRenderer (tersanitasi saat disimpan). --}}
                        <div class="konten mt-4">{!! $proyek->description_html !!}</div>
                    </section>
                @endif
            </div>

            <aside class="space-y-8">
                @if (filled($proyek->role))
                    <section aria-labelledby="judul-peran">
                        <h2 id="judul-peran" class="text-base font-semibold">Peran saya</h2>
                        <p class="mt-2 whitespace-pre-line text-muted">{{ $proyek->role }}</p>
                    </section>
                @endif

                @if ($proyek->skills->isNotEmpty())
                    <section aria-labelledby="judul-teknologi">
                        <h2 id="judul-teknologi" class="text-base font-semibold">Teknologi</h2>
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach ($proyek->skills as $keahlian)
                                <li>
                                    <a href="{{ route('proyek.index', ['teknologi' => [$keahlian->slug]]) }}" class="inline-flex min-h-8 items-center rounded-full bg-surface-muted px-3 text-sm font-medium hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                        {{ $keahlian->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </aside>
        </div>
    </article>
</x-layouts.public>
