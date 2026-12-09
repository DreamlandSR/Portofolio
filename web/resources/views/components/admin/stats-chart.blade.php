{{-- Grafik dirender di server; tooltip via <title>, garis bantu via CSS (tanpa JS). --}}
<div {{ $attributes->merge(['class' => 'viz']) }}>
    <ul class="flex flex-wrap gap-x-5 gap-y-1 text-sm" aria-label="Legenda">
        <li class="flex items-center gap-2"><span aria-hidden="true" class="inline-block h-0.5 w-5 rounded bg-[var(--seri-1)]"></span>Kunjungan</li>
        <li class="flex items-center gap-2"><span aria-hidden="true" class="inline-block h-0.5 w-5 rounded bg-[var(--seri-2)]"></span>Pengunjung unik</li>
    </ul>
    {{-- Di layar sempit grafik digeser horizontal (lebar minimum agar label tetap terbaca). --}}
    <div class="mt-2 overflow-x-auto focus-visible:outline-2 focus-visible:outline-accent" tabindex="0" role="group" aria-label="Grafik kunjungan (geser horizontal di layar sempit)">
    <svg viewBox="0 0 {{ \App\View\Components\Admin\StatsChart::LEBAR }} {{ \App\View\Components\Admin\StatsChart::TINGGI }}" role="img" aria-labelledby="grafik-judul" class="h-auto w-full min-w-[36rem] overflow-visible">
        <title id="grafik-judul">{{ $ringkasanAria }}</title>

        <g class="text-muted" fill="currentColor" font-size="11">
            @foreach ($garisY as $g)
                <line x1="44" x2="540" y1="{{ $g['y'] }}" y2="{{ $g['y'] }}" stroke="currentColor" stroke-opacity="0.2" stroke-width="1" />
                <text x="38" y="{{ $g['y'] + 4 }}" text-anchor="end">{{ number_format($g['nilai'], 0, ',', '.') }}</text>
            @endforeach
            @foreach ($labelX as $l)
                <text x="{{ $l['x'] }}" y="{{ \App\View\Components\Admin\StatsChart::TINGGI - 8 }}" text-anchor="middle">{{ $l['teks'] }}</text>
            @endforeach
        </g>

        <polyline points="{{ $polyKunjungan }}" fill="none" stroke="var(--seri-1)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
        <polyline points="{{ $polyUnik }}" fill="none" stroke="var(--seri-2)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />

        @if ($penanda)
            @foreach ($titik as $t)
                <circle cx="{{ $t['x'] }}" cy="{{ $t['yKunjungan'] }}" r="4" fill="var(--seri-1)" stroke="var(--color-surface)" stroke-width="2" />
                <circle cx="{{ $t['x'] }}" cy="{{ $t['yUnik'] }}" r="4" fill="var(--seri-2)" stroke="var(--color-surface)" stroke-width="2" />
            @endforeach
        @endif

        @if ($titik !== [])
            @php($akhir = end($titik))
            <g fill="currentColor" font-size="12" font-weight="600">
                <text x="{{ $akhir['x'] + 8 }}" y="{{ $labelAkhir['kunjungan'] }}">Kunjungan</text>
                <text x="{{ $akhir['x'] + 8 }}" y="{{ $labelAkhir['unik'] }}">Unik</text>
            </g>
        @endif

        {{-- Area hover per periode: garis bantu + tooltip berisi nilai lengkap. --}}
        @foreach ($titik as $t)
            <g class="viz-hit">
                <title>{{ $t['judul'] }}</title>
                <rect x="{{ $t['x'] - $lebarHit / 2 }}" y="12" width="{{ $lebarHit }}" height="{{ \App\View\Components\Admin\StatsChart::TINGGI - 40 }}" fill="transparent" />
                <line class="viz-garis-bantu" x1="{{ $t['x'] }}" x2="{{ $t['x'] }}" y1="12" y2="{{ \App\View\Components\Admin\StatsChart::TINGGI - 28 }}" stroke="currentColor" stroke-opacity="0.4" stroke-width="1" />
            </g>
        @endforeach
    </svg>
    </div>
</div>
