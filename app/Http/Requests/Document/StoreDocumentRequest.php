<?php

namespace App\Http\Requests\Document;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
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
            'file' => [
                'required',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png',
                'max:10240',
            ],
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
            'title.required' => 'Judul dokumentasi wajib diisi.',
            'title.string' => 'Judul dokumentasi harus berupa teks.',
            'title.max' => 'Judul dokumentasi tidak boleh lebih dari :max karakter.',
            'type.required' => 'Jenis dokumentasi wajib diisi.',
            'type.string' => 'Jenis dokumentasi harus berupa teks.',
            'type.max' => 'Jenis dokumentasi tidak boleh lebih dari :max karakter.',
            'description.string' => 'Deskripsi dokumentasi harus berupa teks.',
            'description.max' => 'Deskripsi dokumentasi tidak boleh lebih dari :max karakter.',
            'activity_id.integer' => 'Kegiatan terkait tidak valid.',
            'activity_id.exists' => 'Kegiatan terkait tidak ditemukan.',
            'file.required' => 'File dokumentasi wajib diunggah.',
            'file.file' => 'Dokumentasi harus berupa berkas yang valid.',
            'file.uploaded' => 'File dokumentasi gagal diunggah.',
            'file.mimes' => 'File dokumentasi harus berformat PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran file dokumentasi tidak boleh lebih dari :max kilobyte.',
        ];
    }
}
