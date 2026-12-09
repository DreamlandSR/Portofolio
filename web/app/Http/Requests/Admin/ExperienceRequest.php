<?php

namespace App\Http\Requests\Admin;

use App\Models\Experience;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi tambah & ubah pengalaman. `ended_on` kosong = masih berlangsung.
 */
class ExperienceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pengalaman = $this->route('experience');

        return $pengalaman instanceof Experience
            ? ($this->user()?->can('update', $pengalaman) ?? false)
            : ($this->user()?->can('create', Experience::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'position' => ['required', 'string', 'max:120'],
            'organization' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'started_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'ended_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:started_on'],
            'description_md' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'position' => 'posisi',
            'organization' => 'perusahaan/organisasi',
            'location' => 'lokasi',
            'started_on' => 'tanggal mulai',
            'ended_on' => 'tanggal selesai',
            'description_md' => 'deskripsi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'started_on.before_or_equal' => 'Tanggal mulai tidak boleh di masa depan.',
            'ended_on.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
