<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCvRequest;
use App\Models\CvFile;
use App\Services\CvService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

final class CvController extends Controller
{
    public function __construct(private readonly CvService $cv) {}

    public function index(): View
    {
        Gate::authorize('viewAny', CvFile::class);

        return view('admin.cv.index', [
            'riwayat' => CvFile::query()->latest('id')->get(),
            'maksMb' => CvService::MAKS_KB / 1024,
        ]);
    }

    public function store(StoreCvRequest $request): RedirectResponse
    {
        Gate::authorize('create', CvFile::class);

        /** @var UploadedFile $file */
        $file = $request->validated('cv');
        $this->cv->store($file);

        return to_route('admin.cv.index')->with('sukses', 'CV diunggah dan dijadikan aktif.');
    }

    public function activate(CvFile $cvFile): RedirectResponse
    {
        Gate::authorize('update', $cvFile);

        $this->cv->activate($cvFile);

        return to_route('admin.cv.index')->with('sukses', 'CV dijadikan aktif.');
    }

    public function destroy(CvFile $cvFile): RedirectResponse
    {
        Gate::authorize('delete', $cvFile);

        $this->cv->delete($cvFile);

        return to_route('admin.cv.index')->with('sukses', 'CV dihapus.');
    }
}
