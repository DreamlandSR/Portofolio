<?php

namespace App\Http\Requests\Admin;

use App\Models\Project;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreProjectImageRequest extends FormRequest
{
    public const MAKS_KB = 5 * 1024;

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
            'image' => ['required', 'file', 'max:'.self::MAKS_KB, 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'],
            'alt' => ['required', 'string', 'max:200'],
        ];
    }

    /**
     * Batas jumlah diperiksa sebelum service dipanggil.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Project $proyek */
                $proyek = $this->route('project');

                if ($proyek->screenshots()->count() >= Project::MAKS_SCREENSHOT) {
                    $validator->errors()->add('image', 'Maksimal '.Project::MAKS_SCREENSHOT.' screenshot per proyek. Hapus salah satu sebelum mengunggah lagi.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['image' => 'screenshot', 'alt' => 'teks alternatif'];
    }
}
