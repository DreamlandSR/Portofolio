<?php

namespace Database\Factories;

use App\Models\Education;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Education>
 */
class EducationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $mulai = fake()->numberBetween(2010, 2022);

        return [
            'institution' => 'Universitas '.fake()->lastName().' Contoh',
            'degree' => fake()->randomElement(['S1 Sistem Informasi', 'S1 Teknik Informatika', 'D3 Teknik Komputer']),
            'start_year' => $mulai,
            'end_year' => $mulai + 4,
            'description' => null,
        ];
    }
}
