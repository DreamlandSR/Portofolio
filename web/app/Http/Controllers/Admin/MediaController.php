<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

final class MediaController extends Controller
{
    public function destroy(Media $media, MediaService $mediaService): RedirectResponse
    {
        Gate::authorize('delete', $media);

        $mediaService->delete($media);

        return back()->with('sukses', 'Gambar dihapus.');
    }
}
