<x-layouts.admin title="Pesan">
    <p class="text-sm text-muted">Pesan dari form kontak. Pesan berumur lebih dari {{ \App\Models\ContactMessage::RETENSI_BULAN }} bulan dihapus otomatis.</p>

    @if ($daftar->isEmpty())
        <p class="mt-6 rounded-xl border border-line bg-surface p-6 text-muted">Belum ada pesan.</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-xl border border-line bg-surface">
            @foreach ($daftar as $pesan)
                <li @if (! $pesan->isRead()) data-belum-dibaca @endif class="relative flex items-start gap-3 px-4 py-3 hover:bg-surface-muted has-[a:focus-visible]:outline-2 has-[a:focus-visible]:outline-accent">
                    <span aria-hidden="true" @class(['mt-2 size-2.5 shrink-0 rounded-full', 'bg-accent' => ! $pesan->isRead(), 'border border-muted' => $pesan->isRead()])></span>
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-baseline justify-between gap-x-3">
                            <a href="{{ route('admin.pesan.show', $pesan) }}" @class(['after:absolute after:inset-0 focus-visible:outline-none', 'font-semibold' => ! $pesan->isRead(), 'text-muted' => $pesan->isRead()])>
                                {{ $pesan->name }}@unless ($pesan->isRead())<span class="sr-only"> (belum dibaca)</span>@endunless
                            </a>
                            <time datetime="{{ $pesan->created_at->toIso8601String() }}" class="text-sm text-muted">{{ $pesan->created_at->translatedFormat('j M Y, H.i') }}</time>
                        </p>
                        <p class="truncate text-sm text-muted">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($pesan->message), 120) }}</p>
                        @unless ($pesan->isRead())
                            <p class="text-xs font-medium text-accent" aria-hidden="true">Belum dibaca</p>
                        @endunless
                    </div>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$daftar" class="mt-6" />
    @endif
</x-layouts.admin>
