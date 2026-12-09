<?php

namespace App\Http\Requests\Admin;

use App\Models\Project;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Urutan, sampul, dan alt semua screenshot satu proyek dalam satu form.
 * Hanya media milik proyek ini yang boleh disebut (cegah IDOR lewat ID media).
 */
class UpdateProjectImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proyek = $this->route('project');

        return $proyek instanceof Project && ($this->user()?->can('update', $proyek) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'gambar' => ['required', 'array'],
            'gambar.*.sort_order' => ['required', 'integer', 'between:0,65535'],
            'gambar.*.alt' => ['required', 'string', 'max:200'],
            'cover' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Project $proyek */
                $proyek = $this->route('project');
                $milikProyek = $proyek->screenshots()->pluck('id')->all();

                $disebut = array_map('intval', array_keys((array) $this->input('gambar', [])));
                if (array_diff($disebut, $milikProyek) !== []) {
                    $validator->errors()->add('gambar', 'Daftar gambar tidak valid untuk proyek ini.');
                }

                if ($this->filled('cover') && ! in_array((int) $this->input('cover'), $milikProyek, true)) {
                    $validator->errors()->add('cover', 'Sampul harus salah satu screenshot proyek ini.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'gambar.*.sort_order' => 'urutan',
            'gambar.*.alt' => 'teks alternatif',
            'cover' => 'sampul',
        ];
    }
}
