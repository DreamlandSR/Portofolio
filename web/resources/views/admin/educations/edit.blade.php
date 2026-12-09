<x-layouts.admin title="Ubah pendidikan">
    <form method="POST" action="{{ route('admin.pendidikan.update', $pendidikan) }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @method('PUT')
        @include('admin.educations._form')
        <x-admin.form-actions :batal="route('admin.pendidikan.index')">Simpan perubahan</x-admin.form-actions>
    </form>
</x-layouts.admin>
