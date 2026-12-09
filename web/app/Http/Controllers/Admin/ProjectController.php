<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SkillGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequest;
use App\Http\Requests\Admin\StoreProjectImageRequest;
use App\Models\Project;
use App\Models\Skill;
use App\Services\MarkdownRenderer;
use App\Services\MediaService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ProjectController extends Controller
{
    public function __construct(private readonly MarkdownRenderer $markdown) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Project::class);

        return view('admin.projects.index', [
            'daftar' => Project::query()->ordered()->withCount('screenshots')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        return view('admin.projects.create', [
            'proyek' => new Project(['sort_order' => 0]),
            'pilihanTeknologi' => $this->pilihanTeknologi(),
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        $proyek = $this->simpan(new Project, $request);

        return to_route('admin.proyek.edit', $proyek)
            ->with('sukses', "Proyek \"{$proyek->title}\" ditambahkan. Unggah screenshot di bawah.");
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        $project->load(['skills', 'screenshots']);

        return view('admin.projects.edit', [
            'proyek' => $project,
            'pilihanTeknologi' => $this->pilihanTeknologi(),
            'maksScreenshot' => Project::MAKS_SCREENSHOT,
            'maksMb' => StoreProjectImageRequest::MAKS_KB / 1024,
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $this->simpan($project, $request);

        return to_route('admin.proyek.edit', $project)->with('sukses', "Proyek \"{$project->title}\" diperbarui.");
    }

    public function destroy(Project $project, MediaService $media): RedirectResponse
    {
        Gate::authorize('delete', $project);

        DB::transaction(function () use ($project, $media): void {
            $media->deleteAllFor($project);
            $project->delete();
        });

        return to_route('admin.proyek.index')->with('sukses', "Proyek \"{$project->title}\" dihapus beserta screenshot-nya.");
    }

    private function simpan(Project $proyek, ProjectRequest $request): Project
    {
        return DB::transaction(function () use ($proyek, $request): Project {
            $proyek->fill($request->safe()->except('skills'));
            $proyek->description_html = $this->markdown->render((string) $proyek->description_md);
            $proyek->save();
            $proyek->skills()->sync($request->validated('skills', []));

            return $proyek;
        });
    }

    /**
     * Keahlian dikelompokkan untuk daftar centang teknologi.
     *
     * @return Collection<int, array{grup: SkillGroup, daftar: EloquentCollection<int, Skill>}>
     */
    private function pilihanTeknologi(): Collection
    {
        $semua = Skill::query()->ordered()->get();

        return collect(SkillGroup::cases())
            ->map(fn (SkillGroup $grup): array => ['grup' => $grup, 'daftar' => $semua->where('group', $grup)->values()])
            ->filter(fn (array $isi): bool => $isi['daftar']->isNotEmpty())
            ->values();
    }
}
