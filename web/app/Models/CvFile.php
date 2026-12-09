<?php

namespace App\Models;

use Database\Factories\CvFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * File CV (PDF) di disk privat `local`. Ubah status aktif hanya lewat CvService.
 *
 * @property int $id
 * @property string $path
 * @property int $size_bytes
 * @property bool $is_active
 * @property Carbon $created_at
 */
class CvFile extends Model
{
    /** @use HasFactory<CvFileFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'path',
        'size_bytes',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
