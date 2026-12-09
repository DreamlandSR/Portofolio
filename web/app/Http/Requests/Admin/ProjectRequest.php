<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectType;
use App\Enums\PublishStatus;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah & ubah proyek. Slug dibuat dari judul bila dikosongkan.
 */
class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proyek = $this->route('project');

        return $proyek instanceof Project
            ? ($this->user()?->can('update', $proyek) ?? false)
            : ($this->user()?->can('create', Project::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => filled($this->input('slug')) ? $this->input('slug') : Str::slug((string) $this->input('title')),
            'is_featured' => $this->boolean('is_featured'),
            'sort_order' => $this->input('sort_order') ?? 0,
            'skills' => $this->input('skills', []),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'slug' => [
                'required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('projects', 'slug')->ignore($this->route('project')),
            ],
            'summary' => ['required', 'string', 'max:300'],
            'description_md' => ['nullable', 'string', 'max:50000'],
            'role' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::enum(ProjectType::class)],
            'demo_url' => ['nullable', 'url:http,https', 'max:255'],
            'repo_url' => ['nullable', 'url:http,https', 'max:255'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'is_featured' => ['boolean'],
            'sort_order' => ['required', 'integer', 'between:0,65535'],
            'skills' => ['array'],
            'skills.*' => ['integer', 'distinct', Rule::exists('skills', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'summary' => 'ringkasan',
            'description_md' => 'deskripsi',
            'role' => 'peran saya',
            'type' => 'jenis proyek',
            'demo_url' => 'URL demo',
            'repo_url' => 'URL repositori',
            'is_featured' => 'unggulan',
            'sort_order' => 'urutan',
            'skills' => 'teknologi',
            'skills.*' => 'teknologi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.',
        ];
    }
}
