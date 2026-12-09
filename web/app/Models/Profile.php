<?php

namespace App\Models;

use App\Enums\MediaCollection;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Profil pemilik situs (satu baris). `bio_html` sengaja tidak fillable:
 * hanya diisi dari hasil MarkdownRenderer.
 *
 * @property int $id
 * @property string $name
 * @property string $headline
 * @property string|null $intro
 * @property string|null $bio_md
 * @property string|null $bio_html
 * @property string|null $public_email
 * @property string|null $linkedin_url
 * @property string|null $github_url
 * @property-read Media|null $photo
 */
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'headline',
        'intro',
        'bio_md',
        'public_email',
        'linkedin_url',
        'github_url',
    ];

    /**
     * Foto profil (satu media di koleksi `photo`).
     *
     * @return MorphOne<Media, $this>
     */
    public function photo(): MorphOne
    {
        return $this->morphOne(Media::class, 'mediable')->where('collection', MediaCollection::Photo);
    }
}
