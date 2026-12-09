<?php

namespace App\Http\Requests\Public;

use App\Enums\ProjectType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filter daftar proyek publik (`?jenis=&teknologi[]=`). Nilai tidak valid
 * dibuang sebelum validasi sehingga pengunjung tidak pernah melihat galat 422.
 */
class ProjectIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $jenis = $this->query('jenis');
        $teknologi = $this->query('teknologi', []);

        $this->merge([
            'jenis' => is_string($jenis) && ProjectType::tryFrom($jenis) !== null ? $jenis : null,
            'teknologi' => collect(is_array($teknologi) ? $teknologi : [$teknologi])
                ->filter(fn (mixed $slug): bool => is_string($slug) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1)
                ->unique()
                ->take(20)
                ->values()
                ->all(),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jenis' => ['nullable', Rule::enum(ProjectType::class)],
            'teknologi' => ['array', 'max:20'],
            'teknologi.*' => ['string', 'max:80'],
        ];
    }

    public function jenis(): ?ProjectType
    {
        return ProjectType::tryFrom((string) $this->validated('jenis'));
    }

    /**
     * @return list<string>
     */
    public function teknologi(): array
    {
        /** @var list<string> $slug */
        $slug = $this->validated('teknologi', []);

        return $slug;
    }
}
