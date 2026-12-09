<?php

namespace Database\Factories;

use App\Enums\ProjectType;
use App\Enums\PublishStatus;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $judul = 'Proyek '.Str::title(fake()->unique()->words(3, true));

        return [
            'title' => $judul,
            'slug' => Str::slug($judul),
            'summary' => 'Ringkasan proyek dummy untuk pengembangan lokal.',
            'description_md' => 'Deskripsi proyek dummy.',
            'description_html' => '<p>Deskripsi proyek dummy.</p>',
            'role' => 'Peran dummy.',
            'type' => fake()->randomElement(ProjectType::cases()),
            'demo_url' => null,
            'repo_url' => null,
            'status' => PublishStatus::Draft,
            'is_featured' => false,
            'sort_order' => fake()->numberBetween(0, 50),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => PublishStatus::Published, 'published_at' => now()]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }
}
