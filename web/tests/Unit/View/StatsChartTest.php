<?php

use App\View\Components\Admin\StatsChart;

/**
 * @return list<array{period: string, pageviews: int, unique_visitors: int}>
 */
function deretBulanan(int $jumlah): array
{
    return array_map(fn (int $i) => [
        'period' => sprintf('2026-%02d-01', $i + 1),
        'pageviews' => 100 * ($i + 1),
        'unique_visitors' => 10 * ($i + 1),
    ], range(0, $jumlah - 1));
}

it('label sumbu X tidak pernah bertabrakan dan selalu memuat periode terakhir', function (int $jumlah) {
    $grafik = new StatsChart(deretBulanan($jumlah), 'month');
    $x = array_column($grafik->labelX, 'x');

    expect(count($grafik->labelX))->toBeLessThanOrEqual(7)
        ->and(end($grafik->labelX)['teks'])->toBe(StatsChart::labelPeriode(sprintf('2026-%02d-01', $jumlah), 'month', false));
    foreach (array_slice($x, 1) as $i => $posisi) {
        expect($posisi - $x[$i])->toBeGreaterThanOrEqual(60, "jarak label ke-{$i}");
    }
})->with([1, 2, 7, 12]);

it('memakai batas sumbu Y bulat kelipatan 1, 2, 5', function (int $maks, int $batas) {
    $grafik = new StatsChart([['period' => '2026-12-01', 'pageviews' => $maks, 'unique_visitors' => 0]], 'day');

    expect(end($grafik->garisY)['nilai'])->toBe($batas);
})->with([
    [0, 4],
    [3, 4],
    [45, 80],
    [120, 200],
    [7650, 8000],
]);

it('memisahkan label akhir yang terlalu berdekatan', function () {
    $grafik = new StatsChart([['period' => '2026-12-01', 'pageviews' => 10, 'unique_visitors' => 10]], 'day');

    expect(abs($grafik->labelAkhir['kunjungan'] - $grafik->labelAkhir['unik']))->toBeGreaterThanOrEqual(14);
});
