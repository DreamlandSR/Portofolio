<?php

namespace App\Models;

use App\Enums\MediaCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * Gambar WebP (full + thumb) milik model lain. Buat dan hapus hanya lewat MediaService
 * agar file dan baris selalu sinkron.
 *
 * @property int $id
 * @property string $mediable_type
 * @property int $mediable_id
 * @property MediaCollection $collection
 * @property string $path
 * @property string $thumb_path
 * @property int $width
 * @property int $height
 * @property int $size_bytes
 * @property string $alt
 * @property bool $is_cover
 * @property int $sort_order
 * @property-read Model $mediable
 */
class Media extends Model
{
    public const DISK = 'public';

    /** @var list<string> */
    protected $fillable = [
        'collection',
        'path',
        'thumb_path',
        'width',
        'height',
        'size_bytes',
        'alt',
        'is_cover',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'collection' => MediaCollection::class,
            'width' => 'integer',
            'height' => 'integer',
            'size_bytes' => 'integer',
            'is_cover' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }

    public function url(): string
    {
        return Storage::disk(self::DISK)->url($this->path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk(self::DISK)->url($this->thumb_path);
    }

    /**
     * Lebar thumbnail (service tidak pernah memperbesar).
     */
    public function thumbWidth(): int
    {
        return min($this->collection->thumbWidth(), $this->width);
    }

    public function thumbHeight(): int
    {
        return max(1, (int) round($this->height * $this->thumbWidth() / max(1, $this->width)));
    }
}
