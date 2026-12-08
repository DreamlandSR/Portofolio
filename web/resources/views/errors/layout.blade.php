{{-- Dipakai oleh halaman error; sengaja minimal dan tidak diindeks. --}}
<x-layouts.public :title="$judul" robots="noindex">
    <section class="mx-auto max-w-3xl px-4 py-20 text-center">
        <p class="text-sm font-semibold text-accent">{{ $kode }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ $judul }}</h1>
        <p class="mt-4 text-muted">{{ $pesan }}</p>
        <p class="mt-8">
            <a href="{{ route('beranda') }}" class="inline-flex min-h-11 items-center rounded-md bg-accent px-4 font-medium text-on-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">Kembali ke beranda</a>
        </p>
    </section>
</x-layouts.public>
