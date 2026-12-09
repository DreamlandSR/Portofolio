@php
    /** @var \App\Models\Education $pendidikan */
    $tahunIni = now()->year;
@endphp
<x-form.field name="institution" label="Institusi" :value="$pendidikan->institution" maxlength="150" required />
<x-form.field name="degree" label="Jurusan / gelar" :value="$pendidikan->degree" maxlength="150" hint="Mis. S1 Sistem Informasi." required />
<div class="grid gap-6 sm:grid-cols-2">
    <x-form.field name="start_year" label="Tahun mulai" type="number" :value="$pendidikan->start_year" min="{{ \App\Http\Requests\Admin\EducationRequest::TAHUN_MINIMUM }}" max="{{ $tahunIni + 1 }}" inputmode="numeric" required />
    <x-form.field name="end_year" label="Tahun selesai" type="number" :value="$pendidikan->end_year" min="{{ \App\Http\Requests\Admin\EducationRequest::TAHUN_MINIMUM }}" max="{{ $tahunIni + 10 }}" inputmode="numeric" hint="Kosongkan bila masih berlangsung." />
</div>
<x-form.textarea name="description" label="Deskripsi" :value="$pendidikan->description" rows="4" maxlength="2000" hint="Opsional, mis. fokus studi atau prestasi. Teks biasa." />
