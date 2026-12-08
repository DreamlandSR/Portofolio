<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

final class DashboardController extends Controller
{
    /**
     * Placeholder; statistik pengunjung ditambahkan di T-17b.
     */
    public function __invoke(): View
    {
        Gate::authorize('admin');

        return view('admin.dashboard');
    }
}
