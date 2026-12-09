<x-layouts.admin title="Tambah pendidikan">
    <form method="POST" action="{{ route('admin.pendidikan.store') }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @include('admin.educations._form')
        <x-admin.form-actions :batal="route('admin.pendidikan.index')">Simpan</x-admin.form-actions>
    </form>
</x-layouts.admin>
