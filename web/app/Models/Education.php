<?php

namespace App\Models;

use Database\Factories\EducationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Riwayat pendidikan. `end_year` null berarti masih berlangsung.
 *
 * @property int $id
 * @property string $institution
 * @property string $degree
 * @property int $start_year
 * @property int|null $end_year
 * @property string|null $description
 */
class Education extends Model
{
    /** @use HasFactory<EducationFactory> */
    use HasFactory;

    protected $table = 'educations';

    /** @var list<string> */
    protected $fillable = [
        'institution',
        'degree',
        'start_year',
        'end_year',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'end_year' => 'integer',
        ];
    }

    /**
     * Periode untuk tampilan, mis. "2022 – sekarang".
     */
    public function period(): string
    {
        return $this->start_year.' – '.($this->end_year ?? 'sekarang');
    }

    /**
     * Terbaru di atas.
     *
     * @param  Builder<Education>  $query
     */
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('start_year')->orderByDesc('id');
    }
}
