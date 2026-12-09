@php
    /** @var \App\Models\Post $artikel */
    $pilihanStatus = collect(\App\Enums\PublishStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    $pilihanKategori = $kategori->pluck('name', 'id')->all();
    $tagTerpilih = collect(old('tags', $artikel->exists ? $artikel->tags->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
@endphp
<x-form.field name="title" label="Judul" :value="$artikel->title" maxlength="150" required />
<x-form.field name="slug" label="Slug" :value="$artikel->slug" maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*" hint="Dipakai di URL /blog/slug. Kosongkan untuk dibuat dari judul." />
<x-form.textarea name="excerpt" label="Ringkasan" :value="$artikel->excerpt" rows="3" maxlength="300" hint="Tampil di daftar artikel dan RSS. Maksimal 300 karakter." required />
<x-form.textarea name="body_md" label="Isi artikel (Markdown)" :value="$artikel->body_md" rows="18" class="font-mono text-sm" pratinjau hint="Blok kode diberi highlight otomatis, mis. ```php. HTML mentah tidak didukung." required />

<div class="grid gap-6 sm:grid-cols-2">
    @if ($kategori->isEmpty())
        <p class="text-sm text-muted">Belum ada kategori. <a href="{{ route('admin.kategori.create') }}" class="font-medium text-accent underline underline-offset-4">Tambah kategori</a> terlebih dahulu.</p>
    @else
        <x-form.select name="category_id" label="Kategori" :options="$pilihanKategori" :value="$artikel->category_id" placeholder="Pilih kategori" required />
    @endif
    <x-form.select name="status" label="Status" :options="$pilihanStatus" :value="$artikel->status?->value ?? 'draft'" hint="Tanggal terbit diisi otomatis saat pertama kali terbit." required />
</div>

<fieldset>
    <legend class="text-sm font-medium">Tag</legend>
    @if ($tag->isEmpty())
        <p class="mt-1 text-sm text-muted">Belum ada tag. <a href="{{ route('admin.tag.create') }}" class="font-medium text-accent underline underline-offset-4">Tambah tag</a>.</p>
    @else
        <div class="mt-1 flex flex-wrap gap-x-5">
            @foreach ($tag as $item)
                <div class="flex min-h-11 items-center gap-2">
                    <input id="tag-{{ $item->id }}" type="checkbox" name="tags[]" value="{{ $item->id }}" @checked(in_array($item->id, $tagTerpilih, true)) class="size-5 accent-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                    <label for="tag-{{ $item->id }}" class="text-sm">{{ $item->name }}</label>
                </div>
            @endforeach
        </div>
    @endif
    @error('tags')
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
    @error('tags.*')
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
</fieldset>

<fieldset class="space-y-4">
    <legend class="text-base font-semibold">Gambar sampul (opsional)</legend>
    @if ($artikel->cover)
        <img src="{{ $artikel->cover->thumbUrl() }}" alt="{{ $artikel->cover->alt }}" width="{{ $artikel->cover->thumbWidth() }}" height="{{ $artikel->cover->thumbHeight() }}" class="w-60 rounded-lg border border-line">
    @endif
    <x-form.field name="cover" :label="$artikel->cover ? 'Ganti sampul' : 'Unggah sampul'" type="file" accept="image/jpeg,image/png,image/webp" class="py-2" hint="JPG, PNG, atau WebP, maksimal {{ $sampulMaksMb }} MB. Dioptimasi otomatis ke WebP; metadata dibuang." />
    <x-form.field name="cover_alt" label="Teks alternatif sampul" :value="$artikel->cover?->alt" maxlength="200" hint="Wajib bila ada sampul." />
</fieldset>
