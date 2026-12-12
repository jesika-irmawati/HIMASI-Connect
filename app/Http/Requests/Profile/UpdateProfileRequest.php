<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to update their own profile.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('profile.update');
    }

    /**
     * Normalise text and optional input before validation.
     */
    protected function prepareForValidation(): void
    {
        $name = is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name');
        $email = is_string($this->input('email'))
            ? Str::lower(trim($this->input('email')))
            : $this->input('email');
        $nim = is_string($this->input('nim')) ? trim($this->input('nim')) : $this->input('nim');
        $noHp = is_string($this->input('no_hp')) ? trim($this->input('no_hp')) : $this->input('no_hp');
        $prodi = is_string($this->input('prodi')) ? trim($this->input('prodi')) : $this->input('prodi');

        $this->merge([
            'name' => $name,
            'email' => $email,
            'nim' => $nim === '' ? null : $nim,
            'no_hp' => $noHp === '' ? null : $noHp,
            'prodi' => $prodi === '' ? null : $prodi,
            'remove_photo' => $this->boolean('remove_photo'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $userId = $this->user()?->getKey();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'nim' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'nim')->ignore($userId),
            ],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'prodi' => ['nullable', 'string', 'max:255'],
            'photo' => [
                'nullable',
                'image',
                'mimetypes:image/jpeg,image/png,image/webp',
                'extensions:jpg,jpeg,png,webp',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:max_width=3000,max_height=3000',
            ],
            'remove_photo' => ['boolean'],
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
            'name.required' => __('Nama lengkap wajib diisi.'),
            'name.string' => __('Nama lengkap harus berupa teks.'),
            'name.max' => __('Nama lengkap tidak boleh lebih dari :max karakter.'),
            'email.required' => __('Email wajib diisi.'),
            'email.string' => __('Email harus berupa teks.'),
            'email.email' => __('Format email tidak valid.'),
            'email.max' => __('Email tidak boleh lebih dari :max karakter.'),
            'email.unique' => __('Email sudah digunakan oleh akun lain.'),
            'nim.string' => __('NIM harus berupa teks.'),
            'nim.max' => __('NIM tidak boleh lebih dari :max karakter.'),
            'nim.unique' => __('NIM sudah digunakan oleh akun lain.'),
            'no_hp.string' => __('Nomor HP harus berupa teks.'),
            'no_hp.max' => __('Nomor HP tidak boleh lebih dari :max karakter.'),
            'prodi.string' => __('Program studi harus berupa teks.'),
            'prodi.max' => __('Program studi tidak boleh lebih dari :max karakter.'),
            'photo.image' => __('Foto profil harus berupa gambar.'),
            'photo.mimetypes' => __('Foto profil harus berformat JPG, JPEG, PNG, atau WEBP.'),
            'photo.extensions' => __('Ekstensi foto profil tidak diizinkan.'),
            'photo.mimes' => __('Foto profil harus berformat JPG, JPEG, PNG, atau WEBP.'),
            'photo.max' => __('Ukuran foto profil tidak boleh lebih dari :max kilobyte.'),
            'photo.dimensions' => __('Dimensi foto profil tidak boleh lebih dari 3000 x 3000 piksel.'),
            'remove_photo.boolean' => __('Pilihan hapus foto profil tidak valid.'),
        ];
    }
}
