<x-layouts.admin title="Profil">
    <form method="POST" action="{{ route('admin.profil.update') }}" enctype="multipart/form-data" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @method('PUT')

        <x-form.field name="name" label="Nama" :value="$profil->name" maxlength="100" autocomplete="name" required />
        <x-form.field name="headline" label="Profesi / headline" :value="$profil->headline" maxlength="120" hint="Mis. Quality Assurance & IT Support." required />
        <x-form.textarea name="intro" label="Perkenalan singkat" :value="$profil->intro" rows="3" maxlength="500" hint="Tampil di Beranda. Maksimal 500 karakter." />
        <x-form.textarea name="bio_md" label="Bio lengkap (Markdown)" pratinjau :value="$profil->bio_md" rows="12" class="font-mono text-sm" hint="Tampil di halaman Tentang. HTML mentah tidak didukung." />

        <fieldset class="space-y-4">
            <legend class="text-base font-semibold">Foto profil</legend>
            @if ($profil->photo)
                <img
                    src="{{ $profil->photo->thumbUrl() }}"
                    alt="{{ $profil->photo->alt }}"
                    width="120"
                    height="{{ (int) round(120 * $profil->photo->height / max(1, $profil->photo->width)) }}"
                    class="size-30 rounded-lg border border-line object-cover"
                >
            @endif
            <x-form.field
                name="photo"
                :label="$profil->photo ? 'Ganti foto' : 'Unggah foto'"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                hint="JPG, PNG, atau WebP, maksimal {{ $fotoMaksMb }} MB. Gambar dioptimasi otomatis ke WebP dan metadata (termasuk lokasi GPS) dibuang."
                class="py-2"
            />
            <x-form.field
                name="photo_alt"
                label="Teks alternatif foto"
                :value="$profil->photo?->alt"
                maxlength="200"
                hint="Wajib bila ada foto. Jelaskan isi foto untuk pembaca layar, mis. “Foto Ryan tersenyum di depan rak server”."
            />
        </fieldset>

        <fieldset class="space-y-4">
            <legend class="text-base font-semibold">Kontak & tautan sosial</legend>
            <x-form.field name="public_email" label="Email publik" type="email" :value="$profil->public_email" autocomplete="email" hint="Kosongkan bila tidak ingin ditampilkan." />
            <x-form.field name="linkedin_url" label="URL LinkedIn" type="url" :value="$profil->linkedin_url" placeholder="https://www.linkedin.com/in/…" />
            <x-form.field name="github_url" label="URL GitHub" type="url" :value="$profil->github_url" placeholder="https://github.com/…" />
        </fieldset>

        <x-form.button>Simpan profil</x-form.button>
    </form>

    @if ($profil->photo)
        {{-- Di luar form utama: form HTML tidak boleh bersarang. --}}
        <form method="POST" action="{{ route('admin.media.destroy', $profil->photo) }}" data-konfirmasi="Hapus foto profil?" class="mt-4">
            @csrf
            @method('DELETE')
            <x-form.button variant="danger">Hapus foto profil</x-form.button>
        </form>
    @endif
</x-layouts.admin>
