<?php

namespace App\Http\Requests\Activity;

use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityRequest extends FormRequest
{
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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'voting_id' => [
                'nullable',
                'integer',
                'exists:votings,id',
                Rule::unique('activities', 'voting_id'),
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
            'title.required' => 'Nama kegiatan wajib diisi.',
            'title.string' => 'Nama kegiatan harus berupa teks.',
            'title.max' => 'Nama kegiatan tidak boleh lebih dari :max karakter.',
            'type.string' => 'Jenis kegiatan harus berupa teks.',
            'type.max' => 'Jenis kegiatan tidak boleh lebih dari :max karakter.',
            'description.required' => 'Deskripsi kegiatan wajib diisi.',
            'description.string' => 'Deskripsi kegiatan harus berupa teks.',
            'description.max' => 'Deskripsi kegiatan tidak boleh lebih dari :max karakter.',
            'starts_at.required' => 'Waktu kegiatan wajib diisi.',
            'starts_at.date' => 'Waktu kegiatan harus berupa tanggal yang valid.',
            'location.string' => 'Lokasi kegiatan harus berupa teks.',
            'location.max' => 'Lokasi kegiatan tidak boleh lebih dari :max karakter.',
            'status.required' => 'Status kegiatan wajib dipilih.',
            'status.in' => 'Status kegiatan tidak valid.',
            'image.image' => 'Gambar kegiatan harus berupa gambar.',
            'image.mimes' => 'Gambar kegiatan harus berformat JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar kegiatan tidak boleh lebih dari :max kilobyte.',
            'voting_id.integer' => 'Voting terkait tidak valid.',
            'voting_id.exists' => 'Voting terkait tidak ditemukan.',
            'voting_id.unique' => 'Voting tersebut sudah terhubung dengan kegiatan lain.',
        ];
    }
}
