<?php

namespace Database\Factories;

use App\Enums\SkillGroup;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nama = Str::title(fake()->unique()->words(2, true));

        return [
            'name' => $nama,
            'slug' => Str::slug($nama),
            'group' => fake()->randomElement(SkillGroup::cases()),
            'level' => fake()->optional()->numberBetween(1, 5),
            'is_primary' => false,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }

    public function primary(): static
    {
        return $this->state(fn (): array => ['is_primary' => true]);
    }
}
