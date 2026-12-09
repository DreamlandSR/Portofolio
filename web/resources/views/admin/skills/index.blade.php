<x-layouts.admin title="Keahlian">
    <div class="flex justify-end">
        <x-admin.add-link :href="route('admin.keahlian.create')">Tambah keahlian</x-admin.add-link>
    </div>

    @forelse ($kelompok as $isi)
        <section aria-labelledby="kelompok-{{ $isi['grup']->value }}" class="mt-6 rounded-xl border border-line bg-surface">
            <h2 id="kelompok-{{ $isi['grup']->value }}" class="border-b border-line px-4 py-3 font-semibold">{{ $isi['grup']->label() }}</h2>
            <ul class="divide-y divide-line">
                @foreach ($isi['daftar'] as $keahlian)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">
                                {{ $keahlian->name }}
                                @if ($keahlian->is_primary)
                                    <span class="ml-1 rounded-full border border-accent/50 px-2 py-0.5 text-xs font-medium text-accent">Utama</span>
                                @endif
                            </p>
                            <p class="text-sm text-muted">
                                Urutan {{ $keahlian->sort_order }}@if ($keahlian->level) · Tingkat {{ $keahlian->level }}/5 @endif
                            </p>
                        </div>
                        <x-admin.row-actions
                            :edit="route('admin.keahlian.edit', $keahlian)"
                            :destroy="route('admin.keahlian.destroy', $keahlian)"
                            :nama="$keahlian->name"
                            jenis="keahlian"
                        />
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="mt-6 rounded-xl border border-line bg-surface p-6 text-muted">Belum ada keahlian.</p>
    @endforelse
</x-layouts.admin>
