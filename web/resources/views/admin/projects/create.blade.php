<x-layouts.admin title="Tambah proyek">
    <form method="POST" action="{{ route('admin.proyek.store') }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @include('admin.projects._form')
        <x-admin.form-actions :batal="route('admin.proyek.index')">Simpan lalu unggah screenshot</x-admin.form-actions>
    </form>
</x-layouts.admin>
