@props(['edit', 'destroy', 'nama', 'jenis'])
{{-- Tombol Ubah/Hapus per baris; hapus meminta konfirmasi (resources/js/confirm.js). --}}
<div class="flex items-center gap-2">
    <a href="{{ $edit }}" class="inline-flex min-h-11 items-center rounded-md border border-line px-3 font-medium hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
        Ubah<span class="sr-only"> {{ $nama }}</span>
    </a>
    <form method="POST" action="{{ $destroy }}" data-konfirmasi="Hapus {{ $jenis }} &quot;{{ $nama }}&quot;?">
        @csrf
        @method('DELETE')
        <x-form.button variant="danger" class="px-3">Hapus<span class="sr-only"> {{ $nama }}</span></x-form.button>
    </form>
</div>
