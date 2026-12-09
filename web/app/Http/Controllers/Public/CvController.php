<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\CvService;
use App\Services\VisitRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CvController extends Controller
{
    /**
     * Mengunduh CV aktif dan mencatat event `cv_download` (bukan pageview).
     */
    public function __invoke(Request $request, CvService $cv, VisitRecorder $kunjungan): StreamedResponse
    {
        $aktif = $cv->active();
        $disk = Storage::disk(CvService::DISK);

        abort_if($aktif === null || ! $disk->exists($aktif->path), 404);

        $kunjungan->record($request, 'cv_download');

        return $disk->download($aktif->path, $cv->downloadName(), [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store',
        ]);
    }
}
