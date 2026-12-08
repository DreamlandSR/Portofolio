<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SkillGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkillRequest;
use App\Models\Skill;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

final class SkillController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Skill::class);

        $keahlian = Skill::query()->ordered()->get();

        return view('admin.skills.index', [
            'kelompok' => collect(SkillGroup::cases())
                ->map(fn (SkillGroup $grup) => ['grup' => $grup, 'daftar' => $keahlian->where('group', $grup)->values()])
                ->filter(fn (array $isi) => $isi['daftar']->isNotEmpty())
                ->values(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Skill::class);

        return view('admin.skills.create', ['keahlian' => new Skill(['sort_order' => 0])]);
    }

    public function store(SkillRequest $request): RedirectResponse
    {
        Gate::authorize('create', Skill::class);

        $keahlian = Skill::query()->create($request->validated());

        return to_route('admin.keahlian.index')->with('sukses', "Keahlian \"{$keahlian->name}\" ditambahkan.");
    }

    public function edit(Skill $skill): View
    {
        Gate::authorize('update', $skill);

        return view('admin.skills.edit', ['keahlian' => $skill]);
    }

    public function update(SkillRequest $request, Skill $skill): RedirectResponse
    {
        Gate::authorize('update', $skill);

        $skill->update($request->validated());

        return to_route('admin.keahlian.index')->with('sukses', "Keahlian \"{$skill->name}\" diperbarui.");
    }

    public function destroy(Skill $skill): RedirectResponse
    {
        Gate::authorize('delete', $skill);

        $skill->delete();

        return to_route('admin.keahlian.index')->with('sukses', "Keahlian \"{$skill->name}\" dihapus.");
    }
}
