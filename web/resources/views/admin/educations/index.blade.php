<x-layouts.admin title="Pendidikan">
    <div class="flex justify-end">
        <x-admin.add-link :href="route('admin.pendidikan.create')">Tambah pendidikan</x-admin.add-link>
    </div>

    @if ($daftar->isEmpty())
        <p class="mt-6 rounded-xl border border-line bg-surface p-6 text-muted">Belum ada pendidikan.</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-xl border border-line bg-surface">
            @foreach ($daftar as $pendidikan)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $pendidikan->institution }}</p>
                        <p class="text-sm text-muted">{{ $pendidikan->degree }}</p>
                        <p class="text-sm text-muted">{{ $pendidikan->period() }}</p>
                    </div>
                    <x-admin.row-actions
                        :edit="route('admin.pendidikan.edit', $pendidikan)"
                        :destroy="route('admin.pendidikan.destroy', $pendidikan)"
                        :nama="$pendidikan->institution"
                        jenis="pendidikan"
                    />
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
