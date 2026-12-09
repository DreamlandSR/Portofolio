@php
    /** @var array{tunggal: string, jamak: string, route: string, maks: int} $jenis */
@endphp
<x-layouts.admin :title="$jenis['jamak']">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.artikel.index') }}" class="font-medium text-accent underline underline-offset-4">← Artikel</a>
        <x-admin.add-link :href="route($jenis['route'].'.create')">Tambah {{ $jenis['tunggal'] }}</x-admin.add-link>
    </div>

    @if ($daftar->isEmpty())
        <p class="mt-6 rounded-xl border border-line bg-surface p-6 text-muted">Belum ada {{ $jenis['tunggal'] }}.</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-xl border border-line bg-surface">
            @foreach ($daftar as $item)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $item->name }}</p>
                        <p class="text-sm text-muted">/{{ $item->slug }} · {{ $item->posts_count }} artikel</p>
                    </div>
                    <x-admin.row-actions
                        :edit="route($jenis['route'].'.edit', $item)"
                        :destroy="route($jenis['route'].'.destroy', $item)"
                        :nama="$item->name"
                        :jenis="$jenis['tunggal']"
                    />
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
