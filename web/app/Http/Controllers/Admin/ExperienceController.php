<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExperienceRequest;
use App\Models\Experience;
use App\Services\MarkdownRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

final class ExperienceController extends Controller
{
    public function __construct(private readonly MarkdownRenderer $markdown) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Experience::class);

        return view('admin.experiences.index', ['daftar' => Experience::query()->latestFirst()->get()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Experience::class);

        return view('admin.experiences.create', ['pengalaman' => new Experience]);
    }

    public function store(ExperienceRequest $request): RedirectResponse
    {
        Gate::authorize('create', Experience::class);

        $pengalaman = $this->simpan(new Experience, $request);

        return to_route('admin.pengalaman.index')->with('sukses', "Pengalaman \"{$pengalaman->position}\" ditambahkan.");
    }

    public function edit(Experience $experience): View
    {
        Gate::authorize('update', $experience);

        return view('admin.experiences.edit', ['pengalaman' => $experience]);
    }

    public function update(ExperienceRequest $request, Experience $experience): RedirectResponse
    {
        Gate::authorize('update', $experience);

        $this->simpan($experience, $request);

        return to_route('admin.pengalaman.index')->with('sukses', "Pengalaman \"{$experience->position}\" diperbarui.");
    }

    public function destroy(Experience $experience): RedirectResponse
    {
        Gate::authorize('delete', $experience);

        $experience->delete();

        return to_route('admin.pengalaman.index')->with('sukses', "Pengalaman \"{$experience->position}\" dihapus.");
    }

    /**
     * Mengisi dari input tervalidasi dan merender deskripsi Markdown ke HTML.
     */
    private function simpan(Experience $pengalaman, ExperienceRequest $request): Experience
    {
        $pengalaman->fill($request->validated());
        $pengalaman->description_html = $this->markdown->render((string) $pengalaman->description_md);
        $pengalaman->save();

        return $pengalaman;
    }
}
