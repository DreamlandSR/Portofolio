<x-layouts.admin :title="'Ubah proyek: '.$proyek->title">
    <form method="POST" action="{{ route('admin.proyek.update', $proyek) }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @method('PUT')
        @include('admin.projects._form')
        <x-admin.form-actions :batal="route('admin.proyek.index')">Simpan perubahan</x-admin.form-actions>
    </form>

    <section aria-labelledby="judul-screenshot" class="mt-8 rounded-xl border border-line bg-surface p-6">
        <h2 id="judul-screenshot" class="text-lg font-semibold">Screenshot ({{ $proyek->screenshots->count() }}/{{ $maksScreenshot }})</h2>

        @if ($proyek->screenshots->count() < $maksScreenshot)
            <form method="POST" action="{{ route('admin.proyek.gambar.store', $proyek) }}" enctype="multipart/form-data" class="mt-4 space-y-4" data-proses="Memproses gambar…" novalidate>
                @csrf
                <x-form.field name="image" label="File screenshot" type="file" accept="image/jpeg,image/png,image/webp" class="py-2" hint="JPG, PNG, atau WebP, maksimal {{ $maksMb }} MB. Dioptimasi otomatis ke WebP 1600 px + thumbnail 480 px; metadata dibuang." required />
                <x-form.field name="alt" label="Teks alternatif" maxlength="200" hint="Jelaskan isi gambar untuk pembaca layar." required />
                <x-form.button>Unggah screenshot</x-form.button>
            </form>
        @else
            <p class="mt-4 text-sm text-muted">Batas {{ $maksScreenshot }} screenshot tercapai. Hapus salah satu untuk mengunggah yang baru.</p>
        @endif

        @if ($proyek->screenshots->isEmpty())
            <p class="mt-6 text-muted">Belum ada screenshot.</p>
        @else
            <form method="POST" action="{{ route('admin.proyek.gambar.update', $proyek) }}" class="mt-6 space-y-4" novalidate>
                @csrf
                @method('PATCH')
                @error('gambar')
                    <p class="text-sm text-danger">{{ $message }}</p>
                @enderror
                @error('cover')
                    <p class="text-sm text-danger">{{ $message }}</p>
                @enderror
                <ul class="space-y-4">
                    @foreach ($proyek->screenshots as $media)
                        @php($nomor = $loop->iteration)
                        <li class="grid gap-4 rounded-lg border border-line p-4 sm:grid-cols-[10rem_1fr]">
                            <img src="{{ $media->thumbUrl() }}" alt="{{ $media->alt }}" width="160" height="{{ (int) round(160 * $media->height / max(1, $media->width)) }}" class="w-40 rounded border border-line">
                            <div class="space-y-3">
                                <x-form.field :name="'gambar['.$media->id.'][alt]'" :id="'alt-'.$media->id" :label="'Teks alternatif gambar '.$nomor" :value="old('gambar.'.$media->id.'.alt', $media->alt)" maxlength="200" required />
                                @error('gambar.'.$media->id.'.alt')
                                    <p class="text-sm text-danger">{{ $message }}</p>
                                @enderror
                                <div class="flex flex-wrap items-end gap-4">
                                    <div class="w-28">
                                        <x-form.field :name="'gambar['.$media->id.'][sort_order]'" :id="'urutan-'.$media->id" :label="'Urutan gambar '.$nomor" type="number" min="0" max="65535" inputmode="numeric" :value="old('gambar.'.$media->id.'.sort_order', $media->sort_order)" />
                                    </div>
                                    <div class="flex min-h-11 items-center gap-2">
                                        <input id="sampul-{{ $media->id }}" type="radio" name="cover" value="{{ $media->id }}" @checked((int) old('cover', $proyek->screenshots->firstWhere('is_cover', true)?->id) === $media->id) class="size-5 accent-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                        <label for="sampul-{{ $media->id }}" class="text-sm">Jadikan sampul</label>
                                    </div>
                                    {{-- Tombol milik form hapus di bawah (form tidak boleh bersarang). --}}
                                    <x-form.button variant="danger" form="hapus-media-{{ $media->id }}" class="px-3">Hapus<span class="sr-only"> gambar {{ $nomor }}</span></x-form.button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <x-form.button>Simpan urutan, sampul &amp; teks alternatif</x-form.button>
            </form>

            @foreach ($proyek->screenshots as $media)
                <form id="hapus-media-{{ $media->id }}" method="POST" action="{{ route('admin.media.destroy', $media) }}" data-konfirmasi="Hapus gambar {{ $loop->iteration }}? File ikut terhapus." class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
        @endif
    </section>

    <section aria-labelledby="judul-bahaya" class="mt-8 rounded-xl border border-danger/50 bg-surface p-6">
        <h2 id="judul-bahaya" class="text-lg font-semibold">Hapus proyek</h2>
        <p class="mt-2 text-sm text-muted">Semua screenshot dan filenya ikut terhapus. Tindakan ini tidak bisa dibatalkan.</p>
        <form method="POST" action="{{ route('admin.proyek.destroy', $proyek) }}" data-konfirmasi="Hapus proyek &quot;{{ $proyek->title }}&quot; beserta semua screenshot?" class="mt-4">
            @csrf
            @method('DELETE')
            <x-form.button variant="danger">Hapus proyek</x-form.button>
        </form>
    </section>
</x-layouts.admin>
