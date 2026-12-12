<?php

namespace App\Http\Requests\Activity;

use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityRequest extends FormRequest
{
    /**
     * Allowed activity image extensions.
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
     * Allowed activity image MIME types.
     *
     * @var array<int, string>
     */
    public const IMAGE_MIMETYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Determine if the user is authorized to create an activity.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('activity.create');
    }

    /**
     * Normalise text input before validation.
     */
    protected function prepareForValidation(): void
    {
        $type = is_string($this->input('type')) ? trim($this->input('type')) : $this->input('type');
        $location = is_string($this->input('location')) ? trim($this->input('location')) : $this->input('location');

        $this->merge([
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'type' => $type === '' ? null : $type,
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : $this->input('description'),
            'location' => $location === '' ? null : $location,
            'voting_id' => $this->input('voting_id') === '' ? null : $this->input('voting_id'),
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
            'type' => ['nullable', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:5000'],
            'starts_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(Activity::STATUSES)],
            'image' => $this->imageRules(),
            'voting_id' => [
                'nullable',
                'integer',
                'exists:votings,id',
                Rule::unique('activities', 'voting_id'),
            ],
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
            'title.required' => __('Nama kegiatan wajib diisi.'),
            'title.string' => __('Nama kegiatan harus berupa teks.'),
            'title.max' => __('Nama kegiatan tidak boleh lebih dari :max karakter.'),
            'type.string' => __('Jenis kegiatan harus berupa teks.'),
            'type.max' => __('Jenis kegiatan tidak boleh lebih dari :max karakter.'),
            'description.required' => __('Deskripsi kegiatan wajib diisi.'),
            'description.string' => __('Deskripsi kegiatan harus berupa teks.'),
            'description.max' => __('Deskripsi kegiatan tidak boleh lebih dari :max karakter.'),
            'starts_at.required' => __('Waktu kegiatan wajib diisi.'),
            'starts_at.date' => __('Waktu kegiatan harus berupa tanggal yang valid.'),
            'location.string' => __('Lokasi kegiatan harus berupa teks.'),
            'location.max' => __('Lokasi kegiatan tidak boleh lebih dari :max karakter.'),
            'status.required' => __('Status kegiatan wajib dipilih.'),
            'status.in' => __('Status kegiatan tidak valid.'),
            'image.image' => __('Gambar kegiatan harus berupa gambar.'),
            'image.mimes' => __('Gambar kegiatan harus berformat JPG, JPEG, PNG, atau WEBP.'),
            'image.mimetypes' => __('Tipe MIME gambar kegiatan tidak diizinkan.'),
            'image.extensions' => __('Ekstensi gambar kegiatan tidak diizinkan.'),
            'image.max' => __('Ukuran gambar kegiatan tidak boleh lebih dari :max kilobyte.'),
            'image.dimensions' => __('Dimensi gambar kegiatan tidak boleh lebih dari 3000 x 3000 piksel.'),
            'voting_id.integer' => __('Voting terkait tidak valid.'),
            'voting_id.exists' => __('Voting terkait tidak ditemukan.'),
            'voting_id.unique' => __('Voting tersebut sudah terhubung dengan kegiatan lain.'),
        ];
    }
}
