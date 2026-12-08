<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Services\MarkdownRenderer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $bio = "Saya menyukai pengujian yang **rapi** dan sistem yang stabil.\n\n- Pengujian manual & otomatis\n- Dukungan IT";

        return [
            'name' => 'Nama Dummy',
            'headline' => 'Quality Assurance & IT Support',
            'intro' => 'Perkenalan singkat dummy untuk pengembangan lokal.',
            'bio_md' => $bio,
            'bio_html' => app(MarkdownRenderer::class)->render($bio),
            'public_email' => 'halo@contoh.test',
            'linkedin_url' => 'https://www.linkedin.com/in/contoh',
            'github_url' => 'https://github.com/contoh',
        ];
    }
}
