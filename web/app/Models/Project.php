<?php

namespace App\Models;

use App\Enums\MediaCollection;
use App\Enums\ProjectType;
use App\Enums\PublishStatus;
use App\Models\Concerns\Publishable;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * Proyek portofolio. `description_html` dan `published_at` sengaja tidak fillable:
 * diisi dari MarkdownRenderer dan trait Publishable.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $summary
 * @property string|null $description_md
 * @property string|null $description_html
 * @property string|null $role
 * @property ProjectType $type
 * @property string|null $demo_url
 * @property string|null $repo_url
 * @property PublishStatus $status
 * @property bool $is_featured
 * @property int $sort_order
 * @property Carbon|null $published_at
 * @property-read Collection<int, Skill> $skills
 * @property-read Collection<int, Media> $screenshots
 * @property-read Media|null $cover
 */
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    use Publishable;

    public const MAKS_SCREENSHOT = 8;

    /** @var list<string> */
    protected $fillable = [
        'title',
        'slug',
        'summary',
        'description_md',
        'role',
        'type',
        'demo_url',
        'repo_url',
        'status',
        'is_featured',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProjectType::class,
            'status' => PublishStatus::class,
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Teknologi (diambil dari daftar keahlian).
     *
     * @return BelongsToMany<Skill, $this>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class);
    }

    /**
     * @return MorphMany<Media, $this>
     */
    public function screenshots(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable')
            ->where('collection', MediaCollection::Screenshots)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Screenshot yang dipilih sebagai sampul (thumbnail di daftar).
     *
     * @return MorphOne<Media, $this>
     */
    public function cover(): MorphOne
    {
        return $this->morphOne(Media::class, 'mediable')
            ->where('collection', MediaCollection::Screenshots)
            ->where('is_cover', true);
    }

    /**
     * Urutan tampil: urutan manual, lalu terbaru.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderByDesc('id');
    }
}
