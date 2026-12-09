<x-layouts.admin title="Blog">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav aria-label="Pengelompokan" class="flex gap-4">
            <a href="{{ route('admin.kategori.index') }}" class="font-medium text-accent underline underline-offset-4">Kategori</a>
            <a href="{{ route('admin.tag.index') }}" class="font-medium text-accent underline underline-offset-4">Tag</a>
        </nav>
        <x-admin.add-link :href="route('admin.artikel.create')">Tulis artikel</x-admin.add-link>
    </div>

    @if ($daftar->isEmpty())
        <p class="mt-6 rounded-xl border border-line bg-surface p-6 text-muted">Belum ada artikel.</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-xl border border-line bg-surface">
            @foreach ($daftar as $artikel)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">
                            {{ $artikel->title }}
                            <span @class([
                                'ml-1 rounded-full border px-2 py-0.5 text-xs font-medium',
                                'border-accent/50 text-accent' => $artikel->isPublished(),
                                'border-line text-muted' => ! $artikel->isPublished(),
                            ])>{{ $artikel->status->label() }}</span>
                        </p>
                        <p class="text-sm text-muted">
                            {{ $artikel->category->name }} · {{ $artikel->reading_minutes }} menit baca
                            @if ($artikel->published_at) · terbit {{ $artikel->published_at->translatedFormat('j M Y') }} @endif
                        </p>
                    </div>
                    <x-admin.row-actions
                        :edit="route('admin.artikel.edit', $artikel)"
                        :destroy="route('admin.artikel.destroy', $artikel)"
                        :nama="$artikel->title"
                        jenis="artikel"
                    />
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
