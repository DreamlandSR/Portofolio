@php /** @var \App\Models\Post $artikel */ @endphp
<x-layouts.public
    :title="$artikel->title" :description="$artikel->excerpt" rss type="article"
    :image="$artikel->cover?->url()" :image-alt="$artikel->cover?->alt" :image-width="$artikel->cover?->width" :image-height="$artikel->cover?->height"
    :published-time="$artikel->published_at?->toIso8601String()" :json-ld="$jsonLd"
>
    <article class="mx-auto max-w-3xl px-4 py-12 sm:py-16">
        <nav aria-label="Remah roti" class="text-sm">
            <a href="{{ route('blog.index') }}" class="inline-flex min-h-6 items-center font-medium text-accent underline underline-offset-4">← Semua artikel</a>
        </nav>

        <header class="mt-6">
            <p class="flex flex-wrap items-center gap-x-2 text-sm text-muted">
                <a href="{{ route('blog.kategori', $artikel->category) }}" class="font-medium text-accent hover:underline">{{ $artikel->category->name }}</a>
                @if ($artikel->published_at)
                    <span aria-hidden="true">·</span>
                    <time datetime="{{ $artikel->published_at->toIso8601String() }}">{{ $artikel->published_at->translatedFormat('j M Y') }}</time>
                @endif
                <span aria-hidden="true">·</span>
                <span>{{ $artikel->reading_minutes }} menit baca</span>
            </p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ $artikel->title }}</h1>
            <p class="mt-3 text-lg text-muted">{{ $artikel->excerpt }}</p>
        </header>

        @if ($artikel->cover)
            <img
                src="{{ $artikel->cover->url() }}"
                srcset="{{ $artikel->cover->thumbUrl() }} {{ $artikel->cover->thumbWidth() }}w, {{ $artikel->cover->url() }} {{ $artikel->cover->width }}w"
                sizes="(min-width: 48rem) 48rem, 100vw"
                alt="{{ $artikel->cover->alt }}"
                width="{{ $artikel->cover->width }}" height="{{ $artikel->cover->height }}"
                fetchpriority="high"
                class="mt-8 h-auto w-full rounded-xl border border-line"
            >
        @endif

        {{-- HTML hasil MarkdownRenderer (tersanitasi saat disimpan). --}}
        <div class="konten mt-10">{!! $artikel->body_html !!}</div>

        @if ($artikel->tags->isNotEmpty())
            <footer class="mt-12 border-t border-line pt-6">
                <h2 class="text-sm font-semibold">Tag</h2>
                <ul class="mt-2 flex flex-wrap gap-2">
                    @foreach ($artikel->tags as $tag)
                        <li><a href="{{ route('blog.tag', $tag) }}" class="inline-flex min-h-8 items-center rounded-full bg-surface-muted px-3 text-sm font-medium hover:underline">#{{ $tag->name }}</a></li>
                    @endforeach
                </ul>
            </footer>
        @endif
    </article>
</x-layouts.public>
