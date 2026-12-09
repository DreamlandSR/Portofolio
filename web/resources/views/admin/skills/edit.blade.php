<x-layouts.admin title="Ubah keahlian">
    <form method="POST" action="{{ route('admin.keahlian.update', $keahlian) }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @method('PUT')
        @include('admin.skills._form')
        <x-admin.form-actions :batal="route('admin.keahlian.index')">Simpan perubahan</x-admin.form-actions>
    </form>
</x-layouts.admin>
