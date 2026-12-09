<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\CvService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CvController extends Controller
{
    /**
     * Mengunduh CV aktif. Pencatatan event unduhan ditambahkan di T-16b.
     */
    public function __invoke(CvService $cv): StreamedResponse
    {
        $aktif = $cv->active();
        $disk = Storage::disk(CvService::DISK);

        abort_if($aktif === null || ! $disk->exists($aktif->path), 404);

        return $disk->download($aktif->path, $cv->downloadName(), [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store',
        ]);
    }
}
