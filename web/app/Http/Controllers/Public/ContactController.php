<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ContactRequest;
use App\Models\ContactMessage;
use App\Models\Profile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

final class ContactController extends Controller
{
    /** Penanda di request: pesan "diterima" (tersimpan atau tertangkap honeypot) dan dihitung rate limit. */
    public const DITERIMA = 'kontak_diterima';

    public function show(): View
    {
        return view('public.contact', [
            'profil' => Profile::query()->first(['public_email', 'linkedin_url', 'github_url']),
        ]);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        // Ditandai di request asli (bukan salinan FormRequest) agar terbaca rate limiter `contact`.
        request()->attributes->set(self::DITERIMA, true);

        if ($request->honeypotTerisi()) {
            // Respons sama dengan sukses agar bot tidak belajar; tanpa data pengirim di log.
            Log::info('Form kontak: kiriman ditolak (honeypot terisi).');

            return back()->with('terkirim', true);
        }

        ContactMessage::query()->create($request->safe()->only(['name', 'email', 'message']));

        return back()->with('terkirim', true);
    }
}
