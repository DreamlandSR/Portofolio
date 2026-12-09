<?php

namespace Database\Factories;

use App\Models\Experience;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Experience>
 */
class ExperienceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $mulai = fake()->dateTimeBetween('-8 years', '-1 year');

        return [
            'position' => fake()->randomElement(['QA Engineer', 'Software Tester', 'IT Support', 'Staf Helpdesk']),
            'organization' => 'PT '.fake()->lastName().' Contoh',
            'location' => fake()->randomElement(['Jakarta', 'Bandung', 'Surabaya', 'Remote']),
            'started_on' => $mulai,
            'ended_on' => fake()->dateTimeBetween($mulai, 'now'),
            'description_md' => 'Deskripsi pekerjaan dummy.',
            'description_html' => '<p>Deskripsi pekerjaan dummy.</p>',
        ];
    }

    public function ongoing(): static
    {
        return $this->state(fn (): array => ['ended_on' => null]);
    }
}
