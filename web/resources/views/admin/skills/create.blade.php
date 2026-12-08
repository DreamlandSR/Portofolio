<x-layouts.admin title="Tambah keahlian">
    <form method="POST" action="{{ route('admin.keahlian.store') }}" class="space-y-6 rounded-xl border border-line bg-surface p-6" novalidate>
        @csrf
        @include('admin.skills._form')
        <div class="flex flex-wrap items-center gap-3">
            <x-form.button>Simpan</x-form.button>
            <a href="{{ route('admin.keahlian.index') }}" class="inline-flex min-h-11 items-center rounded-md px-4 font-medium text-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">Batal</a>
        </div>
    </form>
</x-layouts.admin>
