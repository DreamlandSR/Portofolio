<?php

namespace App\Models;

use Database\Factories\ExperienceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pengalaman kerja. `description_html` sengaja tidak fillable: hanya diisi dari
 * hasil MarkdownRenderer. `ended_on` null berarti masih berlangsung.
 *
 * @property int $id
 * @property string $position
 * @property string $organization
 * @property string|null $location
 * @property Carbon $started_on
 * @property Carbon|null $ended_on
 * @property string|null $description_md
 * @property string|null $description_html
 */
class Experience extends Model
{
    /** @use HasFactory<ExperienceFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'position',
        'organization',
        'location',
        'started_on',
        'ended_on',
        'description_md',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'ended_on' => 'date',
        ];
    }

    public function isOngoing(): bool
    {
        return $this->ended_on === null;
    }

    /**
     * Periode untuk tampilan, mis. "Feb 2023 – sekarang".
     */
    public function period(): string
    {
        return $this->started_on->translatedFormat('M Y').' – '
            .($this->ended_on?->translatedFormat('M Y') ?? 'sekarang');
    }

    /**
     * Terbaru di atas.
     *
     * @param  Builder<Experience>  $query
     */
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('started_on')->orderByDesc('id');
    }
}
