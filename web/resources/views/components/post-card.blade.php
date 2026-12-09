@props(['artikel', 'judulTag' => 'h2'])
@php /** @var \App\Models\Post $artikel */ @endphp
<article data-kartu-artikel {{ $attributes->merge(['class' => 'border-b border-line py-8 first:pt-0 last:border-b-0']) }}>
    <p class="flex flex-wrap items-center gap-x-2 text-sm text-muted">
        @if ($artikel->published_at)
            <time datetime="{{ $artikel->published_at->toIso8601String() }}">{{ $artikel->published_at->translatedFormat('j M Y') }}</time>
            <span aria-hidden="true">·</span>
        @endif
        <span>{{ $artikel->reading_minutes }} menit baca</span>
        <span aria-hidden="true">·</span>
        <a href="{{ route('blog.kategori', $artikel->category) }}" class="font-medium text-accent hover:underline">{{ $artikel->category->name }}</a>
    </p>
    <{{ $judulTag }} class="mt-2 text-xl font-semibold leading-snug sm:text-2xl">
        <a href="{{ route('blog.show', $artikel) }}" class="hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $artikel->title }}</a>
    </{{ $judulTag }}>
    <p class="mt-2 text-muted">{{ $artikel->excerpt }}</p>
    @if ($artikel->tags->isNotEmpty())
        <ul class="mt-3 flex flex-wrap gap-2" aria-label="Tag">
            @foreach ($artikel->tags as $tag)
                <li><a href="{{ route('blog.tag', $tag) }}" class="inline-flex min-h-8 items-center rounded-full bg-surface-muted px-3 text-xs font-medium hover:underline">#{{ $tag->name }}</a></li>
            @endforeach
        </ul>
    @endif
</article>
