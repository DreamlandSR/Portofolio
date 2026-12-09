<?php

namespace App\Http\Requests\Admin;

use App\Models\ContactMessage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MessageStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pesan = $this->route('message');

        return $pesan instanceof ContactMessage && ($this->user()?->can('update', $pesan) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['dibaca' => ['required', 'boolean']];
    }
}
