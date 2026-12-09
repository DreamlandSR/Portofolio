<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Dasar validasi kategori & tag: nama + slug unik (dibuat dari nama bila kosong).
 */
abstract class TaxonomyRequest extends FormRequest
{
    /**
     * @return class-string<Model>
     */
    abstract protected function modelClass(): string;

    abstract protected function routeParameter(): string;

    abstract protected function maksNama(): int;

    public function authorize(): bool
    {
        $item = $this->route($this->routeParameter());

        return $item instanceof Model
            ? ($this->user()?->can('update', $item) ?? false)
            : ($this->user()?->can('create', $this->modelClass()) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => filled($this->input('slug')) ? $this->input('slug') : Str::slug((string) $this->input('name')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tabel = (new ($this->modelClass()))->getTable();

        return [
            'name' => ['required', 'string', 'max:'.$this->maksNama()],
            'slug' => [
                'required', 'string', 'max:'.($this->maksNama() + 10), 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique($tabel, 'slug')->ignore($this->route($this->routeParameter())),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nama'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.'];
    }
}
