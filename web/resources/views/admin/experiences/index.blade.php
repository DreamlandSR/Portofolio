<x-layouts.admin title="Pengalaman">
    <div class="flex justify-end">
        <x-admin.add-link :href="route('admin.pengalaman.create')">Tambah pengalaman</x-admin.add-link>
    </div>

    @if ($daftar->isEmpty())
        <p class="mt-6 rounded-xl border border-line bg-surface p-6 text-muted">Belum ada pengalaman.</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-xl border border-line bg-surface">
            @foreach ($daftar as $pengalaman)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $pengalaman->position }}</p>
                        <p class="text-sm text-muted">
                            {{ $pengalaman->organization }}@if ($pengalaman->location) · {{ $pengalaman->location }}@endif
                        </p>
                        <p class="text-sm text-muted">{{ $pengalaman->period() }}</p>
                    </div>
                    <x-admin.row-actions
                        :edit="route('admin.pengalaman.edit', $pengalaman)"
                        :destroy="route('admin.pengalaman.destroy', $pengalaman)"
                        :nama="$pengalaman->position.' di '.$pengalaman->organization"
                        jenis="pengalaman"
                    />
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
