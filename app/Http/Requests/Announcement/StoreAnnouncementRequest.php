<?php

namespace App\Http\Requests\Announcement;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnnouncementRequest extends FormRequest
{
    /**
     * Allowed announcement image extensions.
     *
     * @var array<int, string>
     */
    public const IMAGE_EXTENSIONS = [
        'jpg',
        'jpeg',
        'png',
        'webp',
    ];

    /**
     * Allowed announcement image MIME types.
     *
     * @var array<int, string>
     */
    public const IMAGE_MIMETYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Determine if the user is authorized to create an announcement.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('announcement.create');
    }

    /**
     * Normalise text and optional input before validation.
     */
    protected function prepareForValidation(): void
    {
        $title = is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title');
        $content = is_string($this->input('content')) ? trim($this->input('content')) : $this->input('content');
        $category = is_string($this->input('category')) ? trim($this->input('category')) : $this->input('category');

        $this->merge([
            'title' => $title,
            'content' => $content,
            'category' => $category === '' ? null : $category,
            'activity_id' => $this->input('activity_id') === '' ? null : $this->input('activity_id'),
            'is_important' => $this->boolean('is_important'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
            'category' => ['required', 'string', 'max:50'],
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'is_important' => ['sometimes', 'boolean'],
            'image' => $this->imageRules(),
        ];
    }

    /**
     * Get the upload validation rules shared by create and update.
     *
     * @return array<int, string>
     */
    protected function imageRules(): array
    {
        return [
            'nullable',
            'image',
            'mimetypes:'.implode(',', self::IMAGE_MIMETYPES),
            'extensions:'.implode(',', self::IMAGE_EXTENSIONS),
            'mimes:'.implode(',', self::IMAGE_EXTENSIONS),
            'max:2048',
            'dimensions:max_width=3000,max_height=3000',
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
            'title.required' => 'Judul pengumuman wajib diisi.',
            'title.string' => 'Judul pengumuman harus berupa teks.',
            'title.max' => 'Judul pengumuman tidak boleh lebih dari :max karakter.',
            'content.required' => 'Isi pengumuman wajib diisi.',
            'content.string' => 'Isi pengumuman harus berupa teks.',
            'content.max' => 'Isi pengumuman tidak boleh lebih dari :max karakter.',
            'category.required' => 'Kategori pengumuman wajib dipilih.',
            'category.string' => 'Kategori pengumuman harus berupa teks.',
            'category.max' => 'Kategori pengumuman tidak boleh lebih dari :max karakter.',
            'activity_id.integer' => 'Kegiatan terkait tidak valid.',
            'activity_id.exists' => 'Kegiatan terkait tidak ditemukan.',
            'is_important.boolean' => 'Pilihan pengumuman penting tidak valid.',
            'image.image' => 'Gambar pengumuman harus berupa gambar.',
            'image.mimes' => 'Gambar pengumuman harus berformat JPG, JPEG, PNG, atau WEBP.',
            'image.mimetypes' => 'Tipe MIME gambar pengumuman tidak diizinkan.',
            'image.extensions' => 'Ekstensi gambar pengumuman tidak diizinkan.',
            'image.max' => 'Ukuran gambar pengumuman tidak boleh lebih dari :max kilobyte.',
            'image.dimensions' => 'Dimensi gambar pengumuman tidak boleh lebih dari 3000 x 3000 piksel.',
        ];
    }
}
