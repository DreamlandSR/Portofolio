<?php

namespace App\Http\Controllers\Public;

use App\Enums\SkillGroup;
use App\Http\Controllers\Controller;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Skill;
use App\Services\CvService;
use Illuminate\Contracts\View\View;

final class AboutController extends Controller
{
    public function __invoke(CvService $cv): View
    {
        $keahlian = Skill::query()->ordered()->get();

        return view('public.about', [
            'profil' => Profile::query()->first(),
            'pengalaman' => Experience::query()->latestFirst()->get(),
            'pendidikan' => Education::query()->latestFirst()->get(),
            'techStack' => collect(SkillGroup::cases())
                ->map(fn (SkillGroup $grup): array => ['grup' => $grup, 'daftar' => $keahlian->where('group', $grup)->values()])
                ->filter(fn (array $isi): bool => $isi['daftar']->isNotEmpty())
                ->values(),
            'cvAktif' => $cv->active(),
        ]);
    }
}
