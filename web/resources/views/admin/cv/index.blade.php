<x-layouts.admin title="CV">
    <section aria-labelledby="judul-unggah" class="rounded-xl border border-line bg-surface p-6">
        <h2 id="judul-unggah" class="text-lg font-semibold">Unggah CV baru</h2>
        <form method="POST" action="{{ route('admin.cv.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4" novalidate>
            @csrf
            <x-form.field
                name="cv"
                label="File CV (PDF)"
                type="file"
                accept="application/pdf"
                hint="PDF saja, maksimal {{ $maksMb }} MB. Unggahan baru langsung menjadi CV aktif; versi lama disimpan sebagai riwayat."
                class="py-2"
                required
            />
            <x-form.button>Unggah</x-form.button>
        </form>
    </section>

    <section aria-labelledby="judul-riwayat" class="mt-6 rounded-xl border border-line bg-surface">
        <h2 id="judul-riwayat" class="border-b border-line px-4 py-3 font-semibold">Riwayat</h2>
        @if ($riwayat->isEmpty())
            <p class="p-4 text-muted">Belum ada CV.</p>
        @else
            <ul class="divide-y divide-line">
                @foreach ($riwayat as $cv)
                    @php($label = 'CV '.$cv->created_at->translatedFormat('j M Y H:i'))
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">
                                {{ $label }}
                                @if ($cv->is_active)
                                    <span class="ml-1 rounded-full border border-accent/50 px-2 py-0.5 text-xs font-medium text-accent">Aktif</span>
                                @endif
                            </p>
                            <p class="text-sm text-muted">{{ Number::fileSize($cv->size_bytes, precision: 1) }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($cv->is_active)
                                <a href="{{ route('cv.unduh') }}" class="inline-flex min-h-11 items-center rounded-md border border-line px-3 font-medium hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                    Unduh<span class="sr-only"> {{ $label }}</span>
                                </a>
                            @else
                                <form method="POST" action="{{ route('admin.cv.activate', $cv) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-form.button variant="secondary" class="px-3">Jadikan aktif<span class="sr-only"> {{ $label }}</span></x-form.button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.cv.destroy', $cv) }}" data-konfirmasi="Hapus {{ $label }}? File ikut terhapus.">
                                @csrf
                                @method('DELETE')
                                <x-form.button variant="danger" class="px-3">Hapus<span class="sr-only"> {{ $label }}</span></x-form.button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.admin>
