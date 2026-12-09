<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ContactRequest;
use App\Models\ContactMessage;
use App\Models\Profile;
use App\Notifications\NewContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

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

        $pesan = ContactMessage::query()->create($request->safe()->only(['name', 'email', 'message']));
        $this->beritahuAdmin($pesan);

        return back()->with('terkirim', true);
    }

    /**
     * Notifikasi ke admin lewat antrean. Kegagalan apa pun tidak membatalkan pesan yang
     * sudah tersimpan; log hanya berisi ID pesan, tanpa data pribadi.
     */
    private function beritahuAdmin(ContactMessage $pesan): void
    {
        $tujuan = config('portofolio.admin_notify_email');
        if (! is_string($tujuan) || $tujuan === '') {
            return;
        }

        try {
            Notification::route('mail', $tujuan)->notify(new NewContactMessage($pesan));
        } catch (Throwable $e) {
            Log::error('Notifikasi pesan kontak gagal dikirim.', ['pesan_id' => $pesan->id, 'galat' => $e::class]);
        }
    }
}
