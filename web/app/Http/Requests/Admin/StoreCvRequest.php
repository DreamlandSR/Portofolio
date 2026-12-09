<?php

namespace App\Http\Requests\Admin;

use App\Models\CvFile;
use App\Rules\PdfFile;
use App\Services\CvService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CvFile::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cv' => ['required', 'file', 'max:'.CvService::MAKS_KB, 'mimes:pdf', 'mimetypes:application/pdf', 'bail', new PdfFile],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['cv' => 'CV'];
    }
}
