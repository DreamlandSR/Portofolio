<?php

namespace App\Models;

use App\Enums\MediaCollection;
use App\Enums\PublishStatus;
use App\Models\Concerns\Publishable;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * Artikel blog. `body_html`, `reading_minutes`, dan `published_at` sengaja tidak
 * fillable: diisi dari MarkdownRenderer dan trait Publishable.
 *
 * @property int $id
 * @property int $category_id
 * @property string $title
 * @property string $slug
 * @property string $excerpt
 * @property string $body_md
 * @property string $body_html
 * @property int $reading_minutes
 * @property PublishStatus $status
 * @property Carbon|null $published_at
 * @property-read Category $category
 * @property-read Collection<int, Tag> $tags
 * @property-read Media|null $cover
 */
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    use Publishable;

    /** @var list<string> */
    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'excerpt',
        'body_md',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'reading_minutes' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Gambar sampul opsional.
     *
     * @return MorphOne<Media, $this>
     */
    public function cover(): MorphOne
    {
        return $this->morphOne(Media::class, 'mediable')->where('collection', MediaCollection::Cover);
    }
}
