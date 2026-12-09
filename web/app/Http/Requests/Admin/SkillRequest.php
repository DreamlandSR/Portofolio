<?php

namespace App\Http\Requests\Admin;

use App\Enums\SkillGroup;
use App\Models\Skill;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah & ubah keahlian. Slug dibuat dari nama bila dikosongkan.
 */
class SkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        $keahlian = $this->route('skill');

        return $keahlian instanceof Skill
            ? ($this->user()?->can('update', $keahlian) ?? false)
            : ($this->user()?->can('create', Skill::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => filled($this->input('slug')) ? $this->input('slug') : Str::slug((string) $this->input('name')),
            'is_primary' => $this->boolean('is_primary'),
            'sort_order' => $this->input('sort_order') ?? 0,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => [
                'required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('skills', 'slug')->ignore($this->route('skill')),
            ],
            'group' => ['required', Rule::enum(SkillGroup::class)],
            'level' => ['nullable', 'integer', 'between:1,5'],
            'is_primary' => ['boolean'],
            'sort_order' => ['required', 'integer', 'between:0,65535'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'group' => 'kelompok',
            'level' => 'tingkat',
            'is_primary' => 'utama',
            'sort_order' => 'urutan',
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
