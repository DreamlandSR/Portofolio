<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use App\Services\StructuredData;
use Illuminate\Contracts\View\View;

final class HomeController extends Controller
{
    public const MAKS_KEAHLIAN = 8;

    public const MAKS_PROYEK = 6;

    public function __invoke(StructuredData $data): View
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
            'ajakan' => route('kontak'),
            'jsonLd' => $profil !== null ? [$data->person($profil)] : [],
        ]);
    }
}
