<?php

namespace App\Http\Controllers\Public;

use App\Enums\ProjectType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ProjectIndexRequest;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

final class ProjectController extends Controller
{
    public const PER_HALAMAN = 12;

    public function index(ProjectIndexRequest $request): View
    {
        $jenis = $request->jenis();

        // Hanya teknologi yang dipakai proyek terbit yang ditawarkan; slug lain diabaikan.
        $pilihanTeknologi = Skill::query()
            ->whereHas('projects', fn (Builder $q) => $q->published())
            ->ordered()
            ->get(['id', 'name', 'slug']);
        $teknologi = array_values(array_intersect($request->teknologi(), $pilihanTeknologi->pluck('slug')->all()));

        // Dalam satu filter: ATAU (salah satu teknologi); antarfilter: DAN.
        $daftar = Project::query()
            ->published()
            ->when($jenis, fn (Builder $q, ProjectType $j) => $q->where('type', $j))
            ->when($teknologi !== [], fn (Builder $q) => $q->whereHas('skills', fn (Builder $s) => $s->whereIn('slug', $teknologi)))
            ->with(['cover', 'skills' => fn ($q) => $q->ordered()])
            ->ordered()
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('public.projects.index', [
            'daftar' => $daftar,
            'pilihanJenis' => ProjectType::cases(),
            'pilihanTeknologi' => $pilihanTeknologi,
            'jenis' => $jenis,
            'teknologi' => $teknologi,
            'difilter' => $jenis !== null || $teknologi !== [],
        ]);
    }

    public function show(Project $project): View
    {
        abort_unless($project->isPublished(), 404);

        $project->load(['skills' => fn ($q) => $q->ordered(), 'screenshots', 'cover']);

        return view('public.projects.show', ['proyek' => $project]);
    }
}
