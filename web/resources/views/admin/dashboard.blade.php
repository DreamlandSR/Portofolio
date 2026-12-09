@php
    /** @var array<string, mixed>|null $statistik */
    $intervalNama = ['day' => 'hari', 'week' => 'pekan', 'month' => 'bulan'];
@endphp
<x-layouts.admin title="Dasbor">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-muted">Statistik pengunjung situs publik.</p>
        <nav aria-label="Rentang waktu statistik">
            <ul class="flex gap-1 rounded-lg border border-line bg-surface p-1">
                @foreach ($pilihanRentang as $nilai => $label)
                    <li>
                        <a href="{{ route('admin.dasbor', ['rentang' => $nilai]) }}"@if ($nilai === $rentang) aria-current="page"@endif
                           class="inline-flex min-h-11 items-center rounded-md px-3 text-sm font-medium text-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent aria-[current=page]:bg-surface-muted aria-[current=page]:text-ink">
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>

    @if ($statistik === null)
        <div role="status" class="mt-6 rounded-xl border border-line bg-surface p-6">
            <p class="font-medium">Statistik sedang tidak tersedia.</p>
            <p class="mt-1 text-sm text-muted">Layanan statistik tidak dapat dihubungi. Bagian lain panel admin tetap bisa dipakai; coba muat ulang beberapa saat lagi.</p>
        </div>
    @else
        @php
            $ringkasan = $statistik['summary'];
            $interval = $statistik['range']['interval'] ?? 'day';
        @endphp

        <dl class="mt-6 grid gap-4 sm:grid-cols-3">
            @foreach ([['Kunjungan', $ringkasan['pageviews']], ['Pengunjung unik', $ringkasan['unique_visitors']], ['Unduhan CV', $ringkasan['cv_downloads']]] as [$label, $nilai])
                <div class="rounded-xl border border-line bg-surface p-5">
                    <dt class="text-sm text-muted">{{ $label }}</dt>
                    <dd class="mt-1 text-3xl font-bold tabular-nums" data-angka="{{ $label }}">{{ number_format($nilai, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>

        <section aria-labelledby="judul-deret" class="mt-6 rounded-xl border border-line bg-surface p-5">
            <h2 id="judul-deret" class="font-semibold">Kunjungan per {{ $intervalNama[$interval] ?? 'hari' }}</h2>
            <x-admin.stats-chart :deret="$statistik['timeseries']" :interval="$interval" class="mt-4" />

            <details class="mt-4 text-sm">
                <summary class="inline-flex min-h-11 cursor-pointer items-center font-medium text-accent">Tampilkan tabel data</summary>
                <div class="mt-2 max-h-80 overflow-auto">
                    <table class="w-full">
                        <caption class="sr-only">Kunjungan dan pengunjung unik per {{ $intervalNama[$interval] ?? 'hari' }}</caption>
                        <thead class="text-left text-muted">
                            <tr><th scope="col" class="py-1 pr-3 font-medium">Periode</th><th scope="col" class="py-1 pr-3 text-right font-medium">Kunjungan</th><th scope="col" class="py-1 text-right font-medium">Pengunjung unik</th></tr>
                        </thead>
                        <tbody class="tabular-nums">
                            @foreach ($statistik['timeseries'] as $p)
                                <tr class="border-t border-line">
                                    <th scope="row" class="py-1 pr-3 text-left font-normal">{{ \App\View\Components\Admin\StatsChart::labelPeriode($p['period'], $interval, true) }}</th>
                                    <td class="py-1 pr-3 text-right">{{ number_format($p['pageviews'], 0, ',', '.') }}</td>
                                    <td class="py-1 text-right">{{ number_format($p['unique_visitors'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>

            <p class="mt-3 text-sm text-muted">
                <strong class="font-medium text-ink">Pengunjung unik</strong> dihitung per hari dari hash anonim (IP + browser + kunci acak harian; IP tidak disimpan).
                Karena kunci berganti setiap hari, orang yang sama di hari berbeda dihitung lagi: angka per pekan/bulan dan total adalah jumlah pengunjung unik harian.
            </p>
        </section>

        <div class="mt-6 grid gap-4 md:grid-cols-2">
            <x-admin.stat-list judul="Halaman terpopuler" kolom="Halaman" :baris="array_map(fn ($b) => ['label' => $b['path'], 'nilai' => $b['pageviews']], $statistik['top_pages'])" />
            <x-admin.stat-list judul="Sumber kunjungan" kolom="Referrer" :baris="array_map(fn ($b) => ['label' => $b['host'] ?? 'Langsung / tidak diketahui', 'nilai' => $b['pageviews']], $statistik['referrers'])" />
            <x-admin.stat-list judul="Perangkat" kolom="Perangkat" persen :baris="array_map(fn ($b) => ['label' => ['desktop' => 'Desktop', 'mobile' => 'Ponsel', 'tablet' => 'Tablet', 'other' => 'Lainnya'][$b['device']] ?? $b['device'], 'nilai' => $b['pageviews']], $statistik['devices'])" />
            <x-admin.stat-list judul="Browser" kolom="Browser" persen :baris="array_map(fn ($b) => ['label' => $b['browser'], 'nilai' => $b['pageviews']], $statistik['browsers'])" />
            @if ($statistik['countries'] !== [])
                <x-admin.stat-list judul="Negara" kolom="Negara" persen :baris="array_map(fn ($b) => ['label' => $b['country'], 'nilai' => $b['pageviews']], $statistik['countries'])" />
            @endif
        </div>
    @endif
</x-layouts.admin>
