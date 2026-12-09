<x-layouts.public
    title="Proyek"
    description="Proyek Quality Assurance dan IT Support: pengujian manual dan otomatis, serta dukungan infrastruktur."
    :canonical="$daftar->currentPage() > 1 ? route('proyek.index', ['page' => $daftar->currentPage()]) : route('proyek.index')"
    :robots="$difilter ? 'noindex, follow' : null"
>
    <div class="mx-auto max-w-6xl px-4 py-12 sm:py-16">
        <header>
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Proyek</h1>
            <p class="mt-2 max-w-2xl text-muted">Pilih jenis atau teknologi untuk menyaring daftar.</p>
        </header>

        <form method="GET" action="{{ route('proyek.index') }}" class="mt-8 rounded-xl border border-line bg-surface-muted p-4 sm:p-6" aria-labelledby="judul-filter">
            <h2 id="judul-filter" class="sr-only">Filter proyek</h2>
            <div class="grid gap-6 md:grid-cols-[16rem_1fr]">
                <div>
                    <label for="jenis" class="block text-sm font-medium">Jenis proyek</label>
                    <select id="jenis" name="jenis" class="mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 text-ink focus:border-accent focus:outline-2 focus:outline-accent">
                        <option value="">Semua jenis</option>
                        @foreach ($pilihanJenis as $pilihan)
                            <option value="{{ $pilihan->value }}" @selected($jenis === $pilihan)>{{ $pilihan->label() }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($pilihanTeknologi->isNotEmpty())
                    <fieldset>
                        <legend class="text-sm font-medium">Teknologi <span class="font-normal text-muted">(salah satu cocok)</span></legend>
                        <div class="mt-1 flex flex-wrap gap-x-5">
                            @foreach ($pilihanTeknologi as $keahlian)
                                <div class="flex min-h-11 items-center gap-2">
                                    <input id="teknologi-{{ $keahlian->slug }}" type="checkbox" name="teknologi[]" value="{{ $keahlian->slug }}" @checked(in_array($keahlian->slug, $teknologi, true)) class="size-5 accent-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                    <label for="teknologi-{{ $keahlian->slug }}" class="text-sm">{{ $keahlian->name }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @endif
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-md bg-accent px-4 font-medium text-on-accent hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                    Terapkan filter
                </button>
                @if ($difilter)
                    <a href="{{ route('proyek.index') }}" class="inline-flex min-h-11 items-center rounded-md px-3 font-medium text-accent underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                        Hapus filter
                    </a>
                @endif
            </div>
        </form>

        <p class="mt-8 text-sm text-muted" role="status">
            {{ $daftar->total() }} proyek{{ $difilter ? ' cocok dengan filter' : '' }}.
        </p>

        @if ($daftar->isEmpty())
            <div class="mt-4 rounded-xl border border-line p-8 text-center">
                <p class="font-medium">Tidak ada proyek{{ $difilter ? ' yang cocok dengan filter ini' : ' untuk ditampilkan' }}.</p>
                @if ($difilter)
                    <p class="mt-2 text-muted">Coba kurangi pilihan atau <a href="{{ route('proyek.index') }}" class="font-medium text-accent underline underline-offset-4">lihat semua proyek</a>.</p>
                @endif
            </div>
        @else
            <ul class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($daftar as $proyek)
                    <li class="flex">
                        <x-project-card :proyek="$proyek" :muat-segera="$loop->index < 3" class="w-full" />
                    </li>
                @endforeach
            </ul>

            <x-pagination :paginator="$daftar" class="mt-10" />
        @endif
    </div>
</x-layouts.public>
