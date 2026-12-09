<?php

namespace App\Http\Requests\Admin;

use App\Models\Education;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi tambah & ubah pendidikan. `end_year` kosong = masih berlangsung.
 */
class EducationRequest extends FormRequest
{
    public const TAHUN_MINIMUM = 1950;

    public function authorize(): bool
    {
        $pendidikan = $this->route('education');

        return $pendidikan instanceof Education
            ? ($this->user()?->can('update', $pendidikan) ?? false)
            : ($this->user()?->can('create', Education::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tahunIni = now()->year;

        return [
            'institution' => ['required', 'string', 'max:150'],
            'degree' => ['required', 'string', 'max:150'],
            'start_year' => ['required', 'integer', 'between:'.self::TAHUN_MINIMUM.','.($tahunIni + 1)],
            'end_year' => ['nullable', 'integer', 'gte:start_year', 'max:'.($tahunIni + 10)],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'institution' => 'institusi',
            'degree' => 'jurusan/gelar',
            'start_year' => 'tahun mulai',
            'end_year' => 'tahun selesai',
            'description' => 'deskripsi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'end_year.gte' => 'Tahun selesai tidak boleh sebelum tahun mulai.',
        ];
    }
}
