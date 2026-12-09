@props(['proyek', 'judulTag' => 'h2', 'muatSegera' => false])
@php
    /** @var \App\Models\Project $proyek */
    $sampul = $proyek->cover;
@endphp
<article data-kartu-proyek {{ $attributes->merge(['class' => 'group relative flex flex-col overflow-hidden rounded-xl border border-line bg-surface has-[a:focus-visible]:outline-2 has-[a:focus-visible]:outline-offset-2 has-[a:focus-visible]:outline-accent']) }}>
    @if ($sampul)
        <img
            src="{{ $sampul->thumbUrl() }}"
            alt="{{ $sampul->alt }}"
            width="{{ $sampul->thumbWidth() }}"
            height="{{ $sampul->thumbHeight() }}"
            @unless ($muatSegera) loading="lazy" @endunless
            decoding="async"
            class="aspect-video w-full border-b border-line object-cover"
        >
    @endif
    <div class="flex flex-1 flex-col gap-3 p-5">
        <p class="text-sm font-medium text-accent">{{ $proyek->type->label() }}</p>
        <{{ $judulTag }} class="text-lg font-semibold leading-snug">
            {{-- Tautan menutupi seluruh kartu (::after) agar target klik luas. --}}
            <a href="{{ route('proyek.show', $proyek) }}" class="after:absolute after:inset-0 focus-visible:outline-none group-focus-within:underline hover:underline">
                {{ $proyek->title }}
            </a>
        </{{ $judulTag }}>
        <p class="text-muted">{{ $proyek->summary }}</p>
        @if ($proyek->skills->isNotEmpty())
            <ul class="mt-auto flex flex-wrap gap-2 pt-2" aria-label="Teknologi">
                @foreach ($proyek->skills as $keahlian)
                    <li class="rounded-full bg-surface-muted px-2.5 py-1 text-xs font-medium">{{ $keahlian->name }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</article>
