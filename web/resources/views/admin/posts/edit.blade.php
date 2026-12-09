<x-layouts.admin :title="'Ubah artikel: '.$artikel->title">
    <form method="POST" action="{{ route('admin.artikel.update', $artikel) }}" enctype="multipart/form-data" class="space-y-6 rounded-xl border border-line bg-surface p-6" data-proses="Menyimpan…" novalidate>
        @csrf
        @method('PUT')
        @include('admin.posts._form')
        <x-admin.form-actions :batal="route('admin.artikel.index')">Simpan perubahan</x-admin.form-actions>
    </form>

    <div class="mt-6 flex flex-wrap gap-3">
        @if ($artikel->cover)
            <form method="POST" action="{{ route('admin.media.destroy', $artikel->cover) }}" data-konfirmasi="Hapus gambar sampul?">
                @csrf
                @method('DELETE')
                <x-form.button variant="secondary">Hapus sampul</x-form.button>
            </form>
        @endif
        <form method="POST" action="{{ route('admin.artikel.destroy', $artikel) }}" data-konfirmasi="Hapus artikel &quot;{{ $artikel->title }}&quot;?">
            @csrf
            @method('DELETE')
            <x-form.button variant="danger">Hapus artikel</x-form.button>
        </form>
    </div>
</x-layouts.admin>
