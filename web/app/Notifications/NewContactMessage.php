<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Email ke admin saat ada pesan kontak baru. Dikirim lewat antrean; payload
 * antrean hanya berisi ID pesan (SerializesModels dari kelas dasar Notification),
 * bukan data pribadi.
 */
final class NewContactMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> Jeda antar percobaan (detik). */
    public array $backoff = [60, 300];

    public function __construct(public readonly ContactMessage $pesan) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pesan baru dari '.Str::limit($this->pesan->name, 60))
            ->greeting('Ada pesan baru dari form kontak')
            ->line('Dari: '.$this->pesan->name)
            ->line('Cuplikan: '.Str::limit(Str::squish($this->pesan->message), 200))
            ->action('Buka di panel admin', route('admin.pesan.show', $this->pesan))
            ->line('Balas langsung ke pengirim dari halaman pesan.');
    }

    /**
     * Gagal setelah semua percobaan: pesan tetap tersimpan; log tanpa data pribadi.
     */
    public function failed(Throwable $e): void
    {
        Log::error('Notifikasi pesan kontak gagal dikirim.', ['pesan_id' => $this->pesan->id, 'galat' => $e::class]);
    }
}
