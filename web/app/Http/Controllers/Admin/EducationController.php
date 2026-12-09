<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EducationRequest;
use App\Models\Education;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

final class EducationController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Education::class);

        return view('admin.educations.index', ['daftar' => Education::query()->latestFirst()->get()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Education::class);

        return view('admin.educations.create', ['pendidikan' => new Education]);
    }

    public function store(EducationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Education::class);

        $pendidikan = Education::query()->create($request->validated());

        return to_route('admin.pendidikan.index')->with('sukses', "Pendidikan \"{$pendidikan->institution}\" ditambahkan.");
    }

    public function edit(Education $education): View
    {
        Gate::authorize('update', $education);

        return view('admin.educations.edit', ['pendidikan' => $education]);
    }

    public function update(EducationRequest $request, Education $education): RedirectResponse
    {
        Gate::authorize('update', $education);

        $education->update($request->validated());

        return to_route('admin.pendidikan.index')->with('sukses', "Pendidikan \"{$education->institution}\" diperbarui.");
    }

    public function destroy(Education $education): RedirectResponse
    {
        Gate::authorize('delete', $education);

        $education->delete();

        return to_route('admin.pendidikan.index')->with('sukses', "Pendidikan \"{$education->institution}\" dihapus.");
    }
}
