<?php

namespace App\View\Components\Admin;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\View\Component;

/**
 * Grafik garis SVG (server-side) untuk deret waktu kunjungan & pengunjung unik.
 * Satu sumbu (keduanya jumlah), label langsung di ujung garis, tooltip `<title>` per
 * periode; tabel data disediakan terpisah di view sebagai alternatif aksesibel.
 */
final class StatsChart extends Component
{
    public const LEBAR = 640;

    public const TINGGI = 240;

    private const KIRI = 44;

    private const KANAN = 100;

    private const ATAS = 12;

    private const BAWAH = 28;

    /** Penanda titik hanya bila titik sedikit (agar 30 titik tidak menumpuk). */
    private const MAKS_PENANDA = 12;

    /** @var list<array{x: float, yKunjungan: float, yUnik: float, label: string, judul: string, kunjungan: int, unik: int}> */
    public array $titik = [];

    /** @var list<array{y: float, nilai: int}> */
    public array $garisY = [];

    /** @var list<array{x: float, teks: string}> */
    public array $labelX = [];

    public string $polyKunjungan = '';

    public string $polyUnik = '';

    public bool $penanda;

    public float $lebarHit;

    /** @var array{kunjungan: float, unik: float} */
    public array $labelAkhir = ['kunjungan' => 0.0, 'unik' => 0.0];

    public string $ringkasanAria;

    /**
     * @param  list<array{period: string, pageviews: int, unique_visitors: int}>  $deret
     */
    public function __construct(public array $deret, public string $interval)
    {
        $n = max(1, count($deret));
        $lebarPlot = self::LEBAR - self::KIRI - self::KANAN;
        $tinggiPlot = self::TINGGI - self::ATAS - self::BAWAH;
        $maks = $this->maksBulat(max([1, ...array_column($deret, 'pageviews'), ...array_column($deret, 'unique_visitors')]));
        $y = fn (int $nilai): float => round(self::ATAS + $tinggiPlot * (1 - $nilai / $maks), 1);

        foreach ($deret as $i => $p) {
            $x = $n === 1 ? self::KIRI + $lebarPlot / 2 : round(self::KIRI + $i * $lebarPlot / ($n - 1), 1);
            $label = self::labelPeriode($p['period'], $interval, false);
            $this->titik[] = [
                'x' => $x,
                'yKunjungan' => $y($p['pageviews']),
                'yUnik' => $y($p['unique_visitors']),
                'label' => $label,
                'judul' => self::labelPeriode($p['period'], $interval, true).': '.number_format($p['pageviews'], 0, ',', '.').' kunjungan, '.number_format($p['unique_visitors'], 0, ',', '.').' pengunjung unik',
                'kunjungan' => $p['pageviews'],
                'unik' => $p['unique_visitors'],
            ];
        }

        $this->polyKunjungan = implode(' ', array_map(fn (array $t): string => $t['x'].','.$t['yKunjungan'], $this->titik));
        $this->polyUnik = implode(' ', array_map(fn (array $t): string => $t['x'].','.$t['yUnik'], $this->titik));
        $this->penanda = count($this->titik) <= self::MAKS_PENANDA;
        $this->lebarHit = $lebarPlot / $n;

        foreach (range(0, 4) as $langkah) {
            $nilai = (int) ($maks * $langkah / 4);
            $this->garisY[] = ['y' => $y($nilai), 'nilai' => $nilai];
        }

        // Maksimal ±6 label sumbu X, selalu termasuk periode terakhir. Bila periode terakhir
        // terlalu dekat dengan label sebelumnya (< satu langkah), label sebelumnya diganti.
        $setiap = max(1, (int) ceil(count($this->titik) / 6));
        $terakhir = count($this->titik) - 1;
        $indeks = array_values(array_filter(array_keys($this->titik), fn (int $i): bool => $i % $setiap === 0));
        if ($indeks !== [] && end($indeks) !== $terakhir) {
            if ($terakhir - end($indeks) < $setiap) {
                array_pop($indeks);
            }
            $indeks[] = $terakhir;
        }
        foreach ($indeks as $i) {
            $this->labelX[] = ['x' => $this->titik[$i]['x'], 'teks' => $this->titik[$i]['label']];
        }

        // Label langsung di ujung garis; digeser bila terlalu dekat (< 14 px).
        $akhir = $this->titik[array_key_last($this->titik) ?? 0] ?? ['yKunjungan' => 0.0, 'yUnik' => 0.0];
        [$a, $b] = [$akhir['yKunjungan'], $akhir['yUnik']];
        if (abs($a - $b) < 14) {
            $tengah = ($a + $b) / 2;
            [$a, $b] = $a <= $b ? [$tengah - 7, $tengah + 7] : [$tengah + 7, $tengah - 7];
        }
        $this->labelAkhir = ['kunjungan' => round($a + 4, 1), 'unik' => round($b + 4, 1)];

        $total = array_sum(array_column($deret, 'pageviews'));
        $this->ringkasanAria = 'Grafik garis kunjungan dan pengunjung unik per '.$this->namaInterval().', '
            .count($deret).' periode, total '.number_format($total, 0, ',', '.').' kunjungan. Rincian ada di tabel data.';
    }

    public function render(): View
    {
        return view('components.admin.stats-chart');
    }

    /**
     * Batas atas sumbu Y yang "bulat" (kelipatan 1, 2, 5 × 10^k) dan habis dibagi 4.
     */
    private function maksBulat(int $nilai): int
    {
        $langkahKasar = $nilai / 4;
        $pangkat = 10 ** (int) floor(log10(max(1, $langkahKasar)));
        foreach ([1, 2, 5, 10] as $kali) {
            $langkah = $kali * $pangkat;
            if ($langkah >= $langkahKasar) {
                return (int) max(4, $langkah * 4);
            }
        }

        return $nilai;
    }

    public static function labelPeriode(string $periode, string $interval, bool $lengkap): string
    {
        $tanggal = Carbon::parse($periode);

        return match ($interval) {
            'month' => $tanggal->translatedFormat($lengkap ? 'F Y' : 'M Y'),
            'week' => ($lengkap ? 'Pekan ' : '').$tanggal->translatedFormat('j M'),
            default => $tanggal->translatedFormat($lengkap ? 'j F Y' : 'j M'),
        };
    }

    private function namaInterval(): string
    {
        return match ($this->interval) {
            'month' => 'bulan',
            'week' => 'pekan',
            default => 'hari',
        };
    }
}
