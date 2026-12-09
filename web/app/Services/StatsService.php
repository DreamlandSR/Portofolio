<?php

namespace App\Services;

use App\Services\Exceptions\ServiceRejected;
use App\Services\Exceptions\ServiceUnavailable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Statistik pengunjung untuk dasbor admin. Gagal mengambil (service mati, timeout,
 * respons rusak) → null, sehingga dasbor tetap tampil dengan pesan.
 */
final class StatsService
{
    /** Rentang yang tersedia di dasbor => label. */
    public const RENTANG = ['7h' => '7 hari', '30h' => '30 hari', '12b' => '12 bulan'];

    public const RENTANG_DEFAULT = '30h';

    public const BATAS_DAFTAR = 10;

    public function __construct(private readonly ServiceClient $service) {}

    /**
     * @return array{from: string, to: string, interval: 'day'|'month'}
     */
    public function parameter(string $rentang, ?Carbon $sekarang = null): array
    {
        $hariIni = ($sekarang ?? now())->copy()->utc()->startOfDay();

        return match ($rentang) {
            '7h' => ['from' => $hariIni->copy()->subDays(6)->toDateString(), 'to' => $hariIni->toDateString(), 'interval' => 'day'],
            '12b' => ['from' => $hariIni->copy()->startOfMonth()->subMonths(11)->toDateString(), 'to' => $hariIni->toDateString(), 'interval' => 'month'],
            default => ['from' => $hariIni->copy()->subDays(29)->toDateString(), 'to' => $hariIni->toDateString(), 'interval' => 'day'],
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    public function ambil(string $rentang): ?array
    {
        $parameter = $this->parameter($rentang);

        try {
            return $this->service->stats($parameter['from'], $parameter['to'], $parameter['interval'], self::BATAS_DAFTAR);
        } catch (ServiceUnavailable|ServiceRejected $e) {
            Log::warning('Statistik tidak tersedia.', ['galat' => $e::class, 'status' => $e->status]);

            return null;
        } catch (Throwable $e) {
            // Galat tak terduga pun tidak boleh membuat dasbor gagal dimuat.
            Log::warning('Statistik tidak tersedia.', ['galat' => $e::class]);

            return null;
        }
    }
}
