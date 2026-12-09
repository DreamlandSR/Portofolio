<?php

namespace App\Models\Concerns;

use App\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Model dengan kolom `status` (PublishStatus) dan `published_at`. Tanggal terbit
 * diisi otomatis saat pertama kali diterbitkan dan tidak berubah setelahnya.
 *
 * @mixin Model
 */
trait Publishable
{
    public static function bootPublishable(): void
    {
        static::saving(function (Model $model): void {
            if ($model->getAttribute('status') === PublishStatus::Published && $model->getAttribute('published_at') === null) {
                $model->setAttribute('published_at', now());
            }
        });
    }

    public function isPublished(): bool
    {
        return $this->getAttribute('status') === PublishStatus::Published;
    }

    /**
     * Hanya yang sudah terbit (untuk halaman publik).
     *
     * @param  Builder<static>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published);
    }
}
