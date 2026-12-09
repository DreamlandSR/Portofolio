<?php

namespace App\Http\Requests\Admin;

use App\Services\StatsService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `?rentang=7h|30h|12b`. Nilai lain diganti default (bukan galat) karena hanya
 * berasal dari tautan di dasbor.
 */
class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rentang = $this->query('rentang');

        $this->merge([
            'rentang' => is_string($rentang) && array_key_exists($rentang, StatsService::RENTANG) ? $rentang : StatsService::RENTANG_DEFAULT,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['rentang' => ['required', Rule::in(array_keys(StatsService::RENTANG))]];
    }

    public function rentang(): string
    {
        return (string) $this->validated('rentang');
    }
}
