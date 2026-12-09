<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MessageStatusRequest;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

final class MessageController extends Controller
{
    public const PER_HALAMAN = 20;

    public function index(): View
    {
        Gate::authorize('viewAny', ContactMessage::class);

        return view('admin.messages.index', [
            'daftar' => ContactMessage::query()->latest()->latest('id')->paginate(self::PER_HALAMAN),
        ]);
    }

    /**
     * Membuka detail sekaligus menandai dibaca (sekali; waktu dibaca tidak ditimpa).
     */
    public function show(ContactMessage $message): View
    {
        Gate::authorize('view', $message);

        if (! $message->isRead()) {
            $message->forceFill(['read_at' => now()])->save();
        }

        return view('admin.messages.show', ['pesan' => $message]);
    }

    public function updateStatus(MessageStatusRequest $request, ContactMessage $message): RedirectResponse
    {
        Gate::authorize('update', $message);

        $dibaca = $request->boolean('dibaca');
        $message->forceFill(['read_at' => $dibaca ? ($message->read_at ?? now()) : null])->save();

        return to_route('admin.pesan.index')->with('sukses', $dibaca ? 'Pesan ditandai sudah dibaca.' : 'Pesan ditandai belum dibaca.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        Gate::authorize('delete', $message);

        $message->delete();

        return to_route('admin.pesan.index')->with('sukses', 'Pesan dihapus.');
    }
}
