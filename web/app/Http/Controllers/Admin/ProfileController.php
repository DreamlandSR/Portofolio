<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Models\Profile;
use App\Services\Exceptions\MediaUploadFailed;
use App\Services\MarkdownRenderer;
use App\Services\MediaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ProfileController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('update', Profile::class);

        return view('admin.profile.edit', [
            'profil' => Profile::query()->with('photo')->firstOrNew(),
            'fotoMaksMb' => UpdateProfileRequest::FOTO_MAKS_KB / 1024,
        ]);
    }

    /**
     * Foto dioptimasi di service lebih dulu; bila gagal, tidak ada yang disimpan
     * (profil, file, maupun baris media) dan admin mendapat pesan yang jelas.
     */
    public function update(UpdateProfileRequest $request, MarkdownRenderer $markdown, MediaService $media): RedirectResponse
    {
        Gate::authorize('update', Profile::class);

        $foto = $request->file('photo');
        $alt = (string) $request->validated('photo_alt');

        try {
            $fotoTeroptimasi = $foto !== null ? $media->optimize($foto, MediaCollection::Photo) : null;
        } catch (MediaUploadFailed $e) {
            return back()->withInput()->withErrors(['photo' => $e->getMessage()]);
        }

        DB::transaction(function () use ($request, $markdown, $media, $fotoTeroptimasi, $alt): void {
            $profil = Profile::query()->with('photo')->firstOrNew();
            $profil->fill($request->safe()->except(['photo', 'photo_alt']));
            $profil->bio_html = $markdown->render((string) $profil->bio_md);
            $profil->save();

            if ($fotoTeroptimasi !== null) {
                $media->attach($profil, MediaCollection::Photo, $fotoTeroptimasi, $alt, replace: true);
            } elseif ($profil->photo !== null && $alt !== '') {
                $profil->photo->update(['alt' => $alt]);
            }
        });

        return to_route('admin.profil.edit')->with('sukses', 'Profil disimpan.');
    }
}
