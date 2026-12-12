<?php

namespace App\Http\Requests\Document;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    /**
     * Allowed document extensions.
     *
     * @var array<int, string>
     */
    public const FILE_EXTENSIONS = [
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'ppt',
        'pptx',
        'txt',
        'jpg',
        'jpeg',
        'png',
    ];

    /**
     * Allowed document MIME types.
     *
     * @var array<int, string>
     */
    public const FILE_MIMETYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain',
        'image/jpeg',
        'image/png',
    ];

    /**
     * Determine if the user is authorized to upload a document.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('document.create');
    }

    /**
     * Normalise text and optional input before validation.
     */
    protected function prepareForValidation(): void
    {
        $title = is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title');
        $type = is_string($this->input('type')) ? trim($this->input('type')) : $this->input('type');
        $description = is_string($this->input('description'))
            ? trim($this->input('description'))
            : $this->input('description');

        $this->merge([
            'title' => $title,
            'type' => $type === '' ? null : $type,
            'description' => $description === '' ? null : $description,
            'activity_id' => $this->input('activity_id') === '' ? null : $this->input('activity_id'),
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
            'type' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:5000'],
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'file' => $this->fileRules(),
        ];
    }

    /**
     * Get the upload validation rules shared by create and update.
     *
     * @return array<int, string>
     */
    protected function fileRules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimetypes:'.implode(',', self::FILE_MIMETYPES),
            'extensions:'.implode(',', self::FILE_EXTENSIONS),
            'mimes:'.implode(',', self::FILE_EXTENSIONS),
            'max:10240',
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
            'title.required' => __('Judul dokumentasi wajib diisi.'),
            'title.string' => __('Judul dokumentasi harus berupa teks.'),
            'title.max' => __('Judul dokumentasi tidak boleh lebih dari :max karakter.'),
            'type.required' => __('Jenis dokumentasi wajib diisi.'),
            'type.string' => __('Jenis dokumentasi harus berupa teks.'),
            'type.max' => __('Jenis dokumentasi tidak boleh lebih dari :max karakter.'),
            'description.string' => __('Deskripsi dokumentasi harus berupa teks.'),
            'description.max' => __('Deskripsi dokumentasi tidak boleh lebih dari :max karakter.'),
            'activity_id.integer' => __('Kegiatan terkait tidak valid.'),
            'activity_id.exists' => __('Kegiatan terkait tidak ditemukan.'),
            'file.required' => __('File dokumentasi wajib diunggah.'),
            'file.file' => __('Dokumentasi harus berupa berkas yang valid.'),
            'file.uploaded' => __('File dokumentasi gagal diunggah.'),
            'file.mimes' => __('File dokumentasi harus berformat PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT, JPG, JPEG, atau PNG.'),
            'file.mimetypes' => __('Tipe MIME file dokumentasi tidak diizinkan.'),
            'file.extensions' => __('Ekstensi file dokumentasi tidak diizinkan.'),
            'file.max' => __('Ukuran file dokumentasi tidak boleh lebih dari :max kilobyte.'),
        ];
    }
}
