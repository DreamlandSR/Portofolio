<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

final class HomeController extends Controller
{
    public const MAKS_KEAHLIAN = 8;

    public const MAKS_PROYEK = 6;

    public function __invoke(): View
    {
        $profil = Profile::query()->with('photo')->first();

        return view('public.home', [
            'profil' => $profil,
            'keahlian' => Skill::query()->where('is_primary', true)->ordered()->limit(self::MAKS_KEAHLIAN)->get(),
            'proyek' => Project::query()
                ->published()
                ->where('is_featured', true)
                ->with(['cover', 'skills' => fn ($q) => $q->ordered()])
                ->ordered()
                ->limit(self::MAKS_PROYEK)
                ->get(),
            'ajakan' => $this->ajakanKontak($profil),
        ]);
    }

    /**
     * Tautan CTA: halaman Kontak bila sudah ada; sebelum itu email publik; selain itu tidak ada.
     */
    private function ajakanKontak(?Profile $profil): ?string
    {
        if (Route::has('kontak')) {
            return route('kontak');
        }

        return filled($profil?->public_email) ? 'mailto:'.$profil->public_email : null;
    }
}
