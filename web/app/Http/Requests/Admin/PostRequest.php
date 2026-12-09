<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Models\Post;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah & ubah artikel. Slug dibuat dari judul bila dikosongkan.
 */
class PostRequest extends FormRequest
{
    public const SAMPUL_MAKS_KB = 5 * 1024;

    public function authorize(): bool
    {
        $artikel = $this->route('post');

        return $artikel instanceof Post
            ? ($this->user()?->can('update', $artikel) ?? false)
            : ($this->user()?->can('create', Post::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => filled($this->input('slug')) ? $this->input('slug') : Str::slug((string) $this->input('title')),
            'tags' => $this->input('tags', []),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $artikel = $this->route('post');

        return [
            'title' => ['required', 'string', 'max:150'],
            'slug' => [
                'required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('posts', 'slug')->ignore($artikel),
                Rule::notIn(['rss']),
            ],
            'excerpt' => ['required', 'string', 'max:300'],
            'body_md' => ['required', 'string', 'max:100000'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'tags' => ['array'],
            'tags.*' => ['integer', 'distinct', Rule::exists('tags', 'id')],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'cover' => ['nullable', 'file', 'max:'.self::SAMPUL_MAKS_KB, 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'],
            'cover_alt' => [
                Rule::requiredIf(fn (): bool => $this->hasFile('cover') || ($artikel instanceof Post && $artikel->cover()->exists())),
                'nullable', 'string', 'max:200',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'excerpt' => 'ringkasan',
            'body_md' => 'isi artikel',
            'category_id' => 'kategori',
            'tags' => 'tag',
            'tags.*' => 'tag',
            'cover' => 'gambar sampul',
            'cover_alt' => 'teks alternatif sampul',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.',
            'slug.not_in' => 'Slug ini dipakai sistem (/blog/rss); pilih slug lain.',
        ];
    }
}
