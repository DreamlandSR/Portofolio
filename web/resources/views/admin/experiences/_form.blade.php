@php
    /** @var \App\Models\Experience $pengalaman */
@endphp
<x-form.field name="position" label="Posisi" :value="$pengalaman->position" maxlength="120" required />
<x-form.field name="organization" label="Perusahaan / organisasi" :value="$pengalaman->organization" maxlength="120" autocomplete="organization" required />
<x-form.field name="location" label="Lokasi" :value="$pengalaman->location" maxlength="120" hint="Opsional, mis. Jakarta atau Remote." />
<div class="grid gap-6 sm:grid-cols-2">
    <x-form.field name="started_on" label="Tanggal mulai" type="date" :value="$pengalaman->started_on?->format('Y-m-d')" required />
    <x-form.field name="ended_on" label="Tanggal selesai" type="date" :value="$pengalaman->ended_on?->format('Y-m-d')" hint="Kosongkan bila masih berlangsung." />
</div>
<x-form.textarea name="description_md" label="Deskripsi (Markdown)" pratinjau :value="$pengalaman->description_md" rows="8" class="font-mono text-sm" hint="Tanggung jawab dan pencapaian. HTML mentah tidak didukung." />
