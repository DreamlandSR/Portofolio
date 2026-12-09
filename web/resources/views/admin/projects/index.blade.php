<x-layouts.admin title="Proyek">
    <div class="flex justify-end">
        <x-admin.add-link :href="route('admin.proyek.create')">Tambah proyek</x-admin.add-link>
    </div>

    @if ($daftar->isEmpty())
        <p class="mt-6 rounded-xl border border-line bg-surface p-6 text-muted">Belum ada proyek.</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-xl border border-line bg-surface">
            @foreach ($daftar as $proyek)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">
                            {{ $proyek->title }}
                            <span @class([
                                'ml-1 rounded-full border px-2 py-0.5 text-xs font-medium',
                                'border-accent/50 text-accent' => $proyek->isPublished(),
                                'border-line text-muted' => ! $proyek->isPublished(),
                            ])>{{ $proyek->status->label() }}</span>
                            @if ($proyek->is_featured)
                                <span class="ml-1 rounded-full border border-line px-2 py-0.5 text-xs font-medium text-muted">Unggulan</span>
                            @endif
                        </p>
                        <p class="text-sm text-muted">{{ $proyek->type->label() }} · {{ $proyek->screenshots_count }} screenshot · urutan {{ $proyek->sort_order }}</p>
                    </div>
                    <x-admin.row-actions
                        :edit="route('admin.proyek.edit', $proyek)"
                        :destroy="route('admin.proyek.destroy', $proyek)"
                        :nama="$proyek->title"
                        jenis="proyek beserta semua screenshot"
                    />
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
