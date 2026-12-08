<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Models\Profile;
use App\Services\MarkdownRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

final class ProfileController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('update', Profile::class);

        return view('admin.profile.edit', ['profil' => Profile::query()->firstOrNew()]);
    }

    public function update(UpdateProfileRequest $request, MarkdownRenderer $markdown): RedirectResponse
    {
        Gate::authorize('update', Profile::class);

        $profil = Profile::query()->firstOrNew();
        $profil->fill($request->validated());
        $profil->bio_html = $markdown->render((string) $profil->bio_md);
        $profil->save();

        return to_route('admin.profil.edit')->with('sukses', 'Profil disimpan.');
    }
}
