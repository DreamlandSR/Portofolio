<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectImageRequest;
use App\Http\Requests\Admin\UpdateProjectImagesRequest;
use App\Models\Project;
use App\Services\Exceptions\MediaUploadFailed;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ProjectImageController extends Controller
{
    public function store(StoreProjectImageRequest $request, Project $project, MediaService $media): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var UploadedFile $file */
        $file = $request->file('image');

        try {
            $media->store($project, MediaCollection::Screenshots, $file, (string) $request->validated('alt'));
        } catch (MediaUploadFailed $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Screenshot diunggah.');
    }

    public function update(UpdateProjectImagesRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        /** @var array<int|string, array{sort_order: int|string, alt: string}> $gambar */
        $gambar = $request->validated('gambar');
        $sampul = $request->validated('cover');

        DB::transaction(function () use ($project, $gambar, $sampul): void {
            foreach ($project->screenshots()->get() as $media) {
                $isian = $gambar[$media->id] ?? null;

                $media->fill([
                    'sort_order' => $isian !== null ? (int) $isian['sort_order'] : $media->sort_order,
                    'alt' => $isian['alt'] ?? $media->alt,
                    'is_cover' => $sampul !== null ? (int) $sampul === $media->id : $media->is_cover,
                ])->save();
            }
        });

        return back()->with('sukses', 'Urutan, sampul, dan teks alternatif disimpan.');
    }
}
