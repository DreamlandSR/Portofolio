<x-layouts.admin title="Tambah pengalaman">
    <form method="POST" action="{{ route('admin.pengalaman.store') }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @include('admin.experiences._form')
        <x-admin.form-actions :batal="route('admin.pengalaman.index')">Simpan</x-admin.form-actions>
    </form>
</x-layouts.admin>
