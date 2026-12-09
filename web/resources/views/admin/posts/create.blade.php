<x-layouts.admin title="Tulis artikel">
    <form method="POST" action="{{ route('admin.artikel.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-xl border border-line bg-surface p-6" data-proses="Menyimpan…" novalidate>
        @csrf
        @include('admin.posts._form')
        <x-admin.form-actions :batal="route('admin.artikel.index')">Simpan</x-admin.form-actions>
    </form>
</x-layouts.admin>
