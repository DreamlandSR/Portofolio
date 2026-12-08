<x-layouts.admin title="Keahlian">
    <div class="flex justify-end">
        <a href="{{ route('admin.keahlian.create') }}" class="inline-flex min-h-11 items-center rounded-md bg-accent px-4 font-medium text-on-accent hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
            Tambah keahlian
        </a>
    </div>

    @forelse ($kelompok as $isi)
        <section aria-labelledby="kelompok-{{ $isi['grup']->value }}" class="mt-6 rounded-xl border border-line bg-surface">
            <h2 id="kelompok-{{ $isi['grup']->value }}" class="border-b border-line px-4 py-3 font-semibold">{{ $isi['grup']->label() }}</h2>
            <ul class="divide-y divide-line">
                @foreach ($isi['daftar'] as $keahlian)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">
                                {{ $keahlian->name }}
                                @if ($keahlian->is_primary)
                                    <span class="ml-1 rounded-full border border-accent/50 px-2 py-0.5 text-xs font-medium text-accent">Utama</span>
                                @endif
                            </p>
                            <p class="text-sm text-muted">
                                Urutan {{ $keahlian->sort_order }}@if ($keahlian->level) · Tingkat {{ $keahlian->level }}/5 @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.keahlian.edit', $keahlian) }}" class="inline-flex min-h-11 items-center rounded-md border border-line px-3 font-medium hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                Ubah<span class="sr-only"> {{ $keahlian->name }}</span>
                            </a>
                            <form method="POST" action="{{ route('admin.keahlian.destroy', $keahlian) }}" data-konfirmasi="Hapus keahlian &quot;{{ $keahlian->name }}&quot;?">
                                @csrf
                                @method('DELETE')
                                <x-form.button variant="danger" class="px-3">Hapus<span class="sr-only"> {{ $keahlian->name }}</span></x-form.button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="mt-6 rounded-xl border border-line bg-surface p-6 text-muted">Belum ada keahlian.</p>
    @endforelse
</x-layouts.admin>
