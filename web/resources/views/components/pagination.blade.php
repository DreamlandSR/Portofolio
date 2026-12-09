@props(['paginator'])
{{-- Paginasi sederhana dan aksesibel (dipakai daftar proyek & blog). --}}
@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman" {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-center gap-2']) }}>
        @php($kelas = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-line px-3 font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent')
        @if ($paginator->onFirstPage())
            <span class="{{ $kelas }} text-muted opacity-60" aria-disabled="true">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $kelas }} hover:bg-surface-muted">Sebelumnya</a>
        @endif

        <ul class="flex flex-wrap gap-2">
            @foreach (range(1, $paginator->lastPage()) as $halaman)
                <li>
                    @if ($halaman === $paginator->currentPage())
                        <span aria-current="page" class="{{ $kelas }} border-accent bg-accent text-on-accent">
                            <span class="sr-only">Halaman </span>{{ $halaman }}
                        </span>
                    @else
                        <a href="{{ $paginator->url($halaman) }}" class="{{ $kelas }} hover:bg-surface-muted">
                            <span class="sr-only">Halaman </span>{{ $halaman }}
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $kelas }} hover:bg-surface-muted">Berikutnya</a>
        @else
            <span class="{{ $kelas }} text-muted opacity-60" aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif
