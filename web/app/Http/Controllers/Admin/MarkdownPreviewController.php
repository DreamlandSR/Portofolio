<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MarkdownPreviewRequest;
use App\Services\MarkdownRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class MarkdownPreviewController extends Controller
{
    /**
     * HTML hasil render (tersanitasi sama seperti saat disimpan).
     */
    public function __invoke(MarkdownPreviewRequest $request, MarkdownRenderer $markdown): JsonResponse
    {
        Gate::authorize('admin');

        return response()->json(['html' => $markdown->render((string) $request->validated('markdown'))]);
    }
}
