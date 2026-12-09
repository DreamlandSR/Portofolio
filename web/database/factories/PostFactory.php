<?php

namespace Database\Factories;

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $judul = 'Artikel '.Str::title(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'title' => $judul,
            'slug' => Str::slug($judul),
            'excerpt' => 'Ringkasan artikel dummy.',
            'body_md' => 'Isi artikel dummy.',
            'body_html' => '<p>Isi artikel dummy.</p>',
            'reading_minutes' => 1,
            'status' => PublishStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => PublishStatus::Published, 'published_at' => now()]);
    }
}
