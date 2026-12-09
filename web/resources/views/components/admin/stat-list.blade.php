@props(['judul', 'baris', 'kolom', 'persen' => false])
@php
    /** @var list<array{label: string, nilai: int}> $baris */
    $total = max([1, array_sum(array_column($baris, 'nilai'))]);
    $maks = max([1, ...array_column($baris, 'nilai')]);
    $idJudul = 'daftar-'.\Illuminate\Support\Str::slug($judul);
@endphp
<section aria-labelledby="{{ $idJudul }}" {{ $attributes->merge(['class' => 'rounded-xl border border-line bg-surface p-5']) }}>
    <h3 id="{{ $idJudul }}" class="font-semibold">{{ $judul }}</h3>
    @if ($baris === [])
        <p class="mt-3 text-sm text-muted">Belum ada data pada rentang ini.</p>
    @else
        <table class="mt-3 w-full text-sm">
            <thead class="sr-only">
                <tr><th scope="col">{{ $kolom }}</th><th scope="col">Kunjungan</th></tr>
            </thead>
            <tbody>
                @foreach ($baris as $b)
                    <tr class="align-top">
                        <th scope="row" class="py-1.5 pr-3 text-left font-normal">
                            <span class="block break-all">{{ $b['label'] }}</span>
                            {{-- Batang satu warna (besaran, bukan identitas). Lebar lewat atribut SVG,
                                 bukan style="" yang diblokir CSP. --}}
                            <svg aria-hidden="true" viewBox="0 0 100 6" preserveAspectRatio="none" class="viz mt-1 block h-1.5 w-full">
                                <rect width="{{ max(1, round(100 * $b['nilai'] / $maks, 1)) }}" height="6" rx="3" fill="var(--seri-1)" />
                            </svg>
                        </th>
                        <td class="whitespace-nowrap py-1.5 text-right tabular-nums">
                            {{ number_format($b['nilai'], 0, ',', '.') }}
                            @if ($persen)
                                <span class="text-muted">({{ round(100 * $b['nilai'] / $total) }}%)</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
