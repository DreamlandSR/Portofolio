<?php

namespace App\Http\Requests\Admin;

use App\Models\Profile;
use App\Rules\HttpsUrlOnHost;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Profile::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'headline' => ['required', 'string', 'max:120'],
            'intro' => ['nullable', 'string', 'max:500'],
            'bio_md' => ['nullable', 'string', 'max:20000'],
            'public_email' => ['nullable', 'email', 'max:255'],
            'linkedin_url' => ['nullable', 'string', 'max:255', new HttpsUrlOnHost(['linkedin.com'])],
            'github_url' => ['nullable', 'string', 'max:255', new HttpsUrlOnHost(['github.com'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'headline' => 'profesi',
            'intro' => 'perkenalan singkat',
            'bio_md' => 'bio',
            'public_email' => 'email publik',
            'linkedin_url' => 'URL LinkedIn',
            'github_url' => 'URL GitHub',
        ];
    }
}
