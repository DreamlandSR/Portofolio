<x-layouts.admin title="Pesan">
    <a href="{{ route('admin.pesan.index') }}" class="font-medium text-accent underline underline-offset-4">← Kotak masuk</a>

    <article class="mt-6 rounded-xl border border-line bg-surface p-6">
        <header class="border-b border-line pb-4">
            <h2 class="text-lg font-semibold">{{ $pesan->name }}</h2>
            <p class="text-muted"><a href="mailto:{{ $pesan->email }}" class="break-all font-medium text-accent underline underline-offset-4">{{ $pesan->email }}</a></p>
            <p class="text-sm text-muted">Dikirim <time datetime="{{ $pesan->created_at->toIso8601String() }}">{{ $pesan->created_at->translatedFormat('j F Y, H.i') }}</time></p>
        </header>
        {{-- Teks pengunjung selalu di-escape. --}}
        <p class="mt-4 whitespace-pre-line break-words">{{ $pesan->message }}</p>
    </article>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="mailto:{{ $pesan->email }}?subject={{ rawurlencode('Re: pesan Anda') }}" class="inline-flex min-h-11 items-center rounded-md bg-accent px-4 font-medium text-on-accent hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">Balas via email</a>
        <form method="POST" action="{{ route('admin.pesan.status', $pesan) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="dibaca" value="0">
            <x-form.button variant="secondary">Tandai belum dibaca</x-form.button>
        </form>
        <form method="POST" action="{{ route('admin.pesan.destroy', $pesan) }}" data-konfirmasi="Hapus pesan ini? Tindakan tidak bisa dibatalkan.">
            @csrf
            @method('DELETE')
            <x-form.button variant="danger">Hapus</x-form.button>
        </form>
    </div>
</x-layouts.admin>
