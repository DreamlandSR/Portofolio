<?php

namespace Database\Factories;

use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Data dummy (bukan data pribadi nyata).
 *
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Pengunjung '.fake()->numberBetween(1, 999),
            'email' => 'pengunjung'.fake()->unique()->numberBetween(1, 99999).'@contoh.test',
            'message' => 'Pesan dummy dari form kontak untuk pengujian.',
        ];
    }

    public function read(): static
    {
        return $this->state(fn (): array => ['read_at' => now()]);
    }
}
