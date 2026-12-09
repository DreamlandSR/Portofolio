<?php

namespace Database\Factories;

use App\Models\CvFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Hanya baris database; file fisiknya dibuat lewat CvService.
 *
 * @extends Factory<CvFile>
 */
class CvFileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => 'cv/'.Str::uuid().'.pdf',
            'size_bytes' => fake()->numberBetween(50_000, 900_000),
            'is_active' => false,
        ];
    }
}
