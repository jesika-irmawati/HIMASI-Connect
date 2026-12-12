<?php

namespace App\Http\Requests\Forum;

use Illuminate\Foundation\Http\FormRequest;

class StoreDiscussionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to create a discussion.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('forum.create');
    }

    /**
     * Normalise text input before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'category' => is_string($this->input('category')) ? trim($this->input('category')) : $this->input('category'),
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : $this->input('description'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * Get custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => __('Judul topik wajib diisi.'),
            'title.string' => __('Judul topik harus berupa teks.'),
            'title.max' => __('Judul topik tidak boleh lebih dari :max karakter.'),
            'category.required' => __('Kategori topik wajib diisi.'),
            'category.string' => __('Kategori topik harus berupa teks.'),
            'category.max' => __('Kategori topik tidak boleh lebih dari :max karakter.'),
            'description.required' => __('Deskripsi topik wajib diisi.'),
            'description.string' => __('Deskripsi topik harus berupa teks.'),
            'description.max' => __('Deskripsi topik tidak boleh lebih dari :max karakter.'),
        ];
    }
}
