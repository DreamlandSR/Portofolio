<x-layouts.public :title="$judul" :description="$deskripsi" :canonical="$rute($daftar->currentPage())" rss>
    <div class="mx-auto max-w-3xl px-4 py-12 sm:py-16">
        <header>
            @if ($judul !== 'Blog')
                <a href="{{ route('blog.index') }}" class="inline-flex min-h-6 items-center text-sm font-medium text-accent underline underline-offset-4">← Semua artikel</a>
            @endif
            <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">{{ $judul }}</h1>
            <p class="mt-2 text-muted">{{ $deskripsi }}</p>
            <p class="mt-3 text-sm">
                <a href="{{ route('blog.rss') }}" class="font-medium text-accent underline underline-offset-4">Berlangganan via RSS</a>
                <span class="text-muted">· dapatkan artikel baru di aplikasi pembaca feed</span>
            </p>
        </header>

        @if ($daftar->isEmpty())
            <p class="mt-10 rounded-xl border border-line p-8 text-center font-medium">Belum ada artikel di sini.</p>
        @else
            <div class="mt-10">
                @foreach ($daftar as $artikel)
                    <x-post-card :artikel="$artikel" />
                @endforeach
            </div>

            <x-pagination :paginator="$daftar" class="mt-6" />
        @endif
    </div>
</x-layouts.public>
