<?php

namespace App\Rules;

use Closure;
use finfo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Memeriksa ISI file (bukan nama/ekstensi atau MIME dari klien): diawali `%PDF-`
 * dan dideteksi `application/pdf` oleh libmagic.
 */
final class PdfFile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $path = $value instanceof UploadedFile ? $value->getRealPath() : false;
        $awal = $path !== false ? (string) file_get_contents($path, false, null, 0, 5) : '';
        $mime = $path !== false ? (new finfo(FILEINFO_MIME_TYPE))->file($path) : false;

        if ($awal !== '%PDF-' || $mime !== 'application/pdf') {
            $fail('validation.pdf_file')->translate();
        }
    }
}
