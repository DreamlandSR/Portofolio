<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DashboardRequest;
use App\Services\StatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

final class DashboardController extends Controller
{
    /**
     * Statistik pengunjung dari service Rust; bila service tidak tersedia, dasbor tetap
     * tampil dengan pesan.
     */
    public function __invoke(DashboardRequest $request, StatsService $stats): View
    {
        Gate::authorize('admin');

        $rentang = $request->rentang();

        return view('admin.dashboard', [
            'rentang' => $rentang,
            'pilihanRentang' => StatsService::RENTANG,
            'statistik' => $stats->ambil($rentang),
        ]);
    }
}
