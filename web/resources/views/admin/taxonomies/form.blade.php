@php
    /** @var array{tunggal: string, jamak: string, route: string, maks: int} $jenis */
    $baru = ! $item->exists;
@endphp
<x-layouts.admin :title="($baru ? 'Tambah ' : 'Ubah ').$jenis['tunggal']">
    <form method="POST" action="{{ $baru ? route($jenis['route'].'.store') : route($jenis['route'].'.update', $item) }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @unless ($baru)
            @method('PUT')
        @endunless
        <x-form.field name="name" label="Nama" :value="$item->name" :maxlength="$jenis['maks']" required />
        <x-form.field name="slug" label="Slug" :value="$item->slug" pattern="[a-z0-9]+(-[a-z0-9]+)*" hint="Dipakai di URL. Kosongkan untuk dibuat dari nama." />
        <x-admin.form-actions :batal="route($jenis['route'].'.index')">{{ $baru ? 'Simpan' : 'Simpan perubahan' }}</x-admin.form-actions>
    </form>
</x-layouts.admin>
