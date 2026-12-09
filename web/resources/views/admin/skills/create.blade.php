<x-layouts.admin title="Tambah keahlian">
    <form method="POST" action="{{ route('admin.keahlian.store') }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @include('admin.skills._form')
        <x-admin.form-actions :batal="route('admin.keahlian.index')">Simpan</x-admin.form-actions>
    </form>
</x-layouts.admin>
