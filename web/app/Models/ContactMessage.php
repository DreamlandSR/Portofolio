<?php

namespace App\Models;

use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pesan form kontak. Data pribadi terenkripsi di database (APP_KEY) dan tidak
 * boleh ditulis ke log. Dihapus otomatis setelah RETENSI_BULAN (model:prune harian).
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $message
 * @property Carbon|null $read_at
 * @property Carbon $created_at
 */
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    use MassPrunable;

    public const RETENSI_BULAN = 12;

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'message'];

    /** @var list<string> */
    protected $hidden = ['name', 'email', 'message'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'email' => 'encrypted',
            'message' => 'encrypted',
            'read_at' => 'datetime',
        ];
    }

    /**
     * Pesan yang melewati masa retensi (dipakai `model:prune`).
     *
     * @return Builder<ContactMessage>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<=', now()->subMonths(self::RETENSI_BULAN));
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
