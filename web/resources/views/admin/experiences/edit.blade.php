<x-layouts.admin title="Ubah pengalaman">
    <form method="POST" action="{{ route('admin.pengalaman.update', $pengalaman) }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @method('PUT')
        @include('admin.experiences._form')
        <x-admin.form-actions :batal="route('admin.pengalaman.index')">Simpan perubahan</x-admin.form-actions>
    </form>
</x-layouts.admin>
