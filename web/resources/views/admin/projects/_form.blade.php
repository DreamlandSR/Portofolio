@php
    /** @var \App\Models\Project $proyek */
    $pilihanJenis = collect(\App\Enums\ProjectType::cases())->mapWithKeys(fn ($j) => [$j->value => $j->label()])->all();
    $pilihanStatus = collect(\App\Enums\PublishStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    $teknologiTerpilih = collect(old('skills', $proyek->exists ? $proyek->skills->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
@endphp
<x-form.field name="title" label="Judul" :value="$proyek->title" maxlength="150" required />
<x-form.field name="slug" label="Slug" :value="$proyek->slug" maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*" hint="Dipakai di URL /proyek/slug. Kosongkan untuk dibuat dari judul." />
<x-form.textarea name="summary" label="Ringkasan" :value="$proyek->summary" rows="3" maxlength="300" hint="Tampil di kartu daftar proyek. Maksimal 300 karakter." required />
<x-form.textarea name="description_md" label="Deskripsi (Markdown)" pratinjau :value="$proyek->description_md" rows="12" class="font-mono text-sm" hint="HTML mentah tidak didukung." />
<x-form.textarea name="role" label="Peran saya" :value="$proyek->role" rows="3" maxlength="2000" />

<div class="grid gap-6 sm:grid-cols-2">
    <x-form.select name="type" label="Jenis proyek" :options="$pilihanJenis" :value="$proyek->type?->value" required />
    <x-form.select name="status" label="Status" :options="$pilihanStatus" :value="$proyek->status?->value ?? 'draft'" hint="Hanya proyek terbit yang tampil di situs." required />
</div>

<div class="grid gap-6 sm:grid-cols-2">
    <x-form.field name="demo_url" label="URL demo" type="url" :value="$proyek->demo_url" placeholder="https://…" hint="Opsional." />
    <x-form.field name="repo_url" label="URL repositori" type="url" :value="$proyek->repo_url" placeholder="https://github.com/…" hint="Opsional." />
</div>

<fieldset>
    <legend class="text-sm font-medium">Teknologi</legend>
    @if ($pilihanTeknologi->isEmpty())
        <p class="mt-1 text-sm text-muted">Belum ada keahlian. <a href="{{ route('admin.keahlian.create') }}" class="font-medium text-accent underline underline-offset-4">Tambah keahlian</a> terlebih dahulu.</p>
    @else
        <p class="mt-1 text-sm text-muted">Dipilih dari daftar keahlian.</p>
        <div class="mt-2 grid gap-4 sm:grid-cols-2">
            @foreach ($pilihanTeknologi as $isi)
                <fieldset>
                    <legend class="text-sm text-muted">{{ $isi['grup']->label() }}</legend>
                    @foreach ($isi['daftar'] as $keahlian)
                        <div class="flex min-h-11 items-center gap-3">
                            <input id="teknologi-{{ $keahlian->id }}" type="checkbox" name="skills[]" value="{{ $keahlian->id }}" @checked(in_array($keahlian->id, $teknologiTerpilih, true)) class="size-5 accent-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                            <label for="teknologi-{{ $keahlian->id }}" class="text-sm">{{ $keahlian->name }}</label>
                        </div>
                    @endforeach
                </fieldset>
            @endforeach
        </div>
    @endif
    @error('skills')
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
    @error('skills.*')
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
</fieldset>

<div class="grid gap-6 sm:grid-cols-2">
    <x-form.field name="sort_order" label="Urutan" type="number" :value="$proyek->sort_order" min="0" max="65535" inputmode="numeric" hint="Angka kecil tampil lebih dulu." />
    <x-form.checkbox name="is_featured" label="Proyek unggulan (tampil di Beranda)" :checked="$proyek->is_featured" />
</div>
