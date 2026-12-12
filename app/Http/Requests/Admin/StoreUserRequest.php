<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to create an account.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', User::class);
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
        $nim = is_string($this->input('nim/nip')) ? trim($this->input('nim/nip')) : $this->input('nim/nip');
        $noHp = is_string($this->input('no_hp')) ? trim($this->input('no_hp')) : $this->input('no_hp');
        $prodi = is_string($this->input('prodi')) ? trim($this->input('prodi')) : $this->input('prodi');
        $position = is_string($this->input('position')) ? trim($this->input('position')) : $this->input('position');

        $this->merge([
            'name' => $name,
            'email' => $email,
            'nim/nip' => $nim === '' ? null : $nim,
            'no_hp' => $noHp === '' ? null : $noHp,
            'prodi' => $prodi === '' ? null : $prodi,
            'position' => $position === '' ? null : $position,
            'role_id' => $this->input('role_id') === '' ? null : $this->input('role_id'),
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
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'nim/nip' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'nim/nip'),
            ],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'prodi' => ['nullable', 'string', 'max:255'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'position' => ['nullable', 'string', 'max:255'],
            'password' => [
                'required',
                'string',
                'confirmed',
                PasswordRule::defaults(),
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
            'name.required' => __('Nama pengguna wajib diisi.'),
            'name.string' => __('Nama pengguna harus berupa teks.'),
            'name.max' => __('Nama pengguna tidak boleh lebih dari :max karakter.'),
            'email.required' => __('Email pengguna wajib diisi.'),
            'email.string' => __('Email pengguna harus berupa teks.'),
            'email.email' => __('Format email pengguna tidak valid.'),
            'email.max' => __('Email pengguna tidak boleh lebih dari :max karakter.'),
            'email.unique' => __('Email pengguna sudah digunakan.'),
            'nim/nip.string' => __('NIM/NIP harus berupa teks.'),
            'nim/nip.max' => __('NIM/NIP tidak boleh lebih dari :max karakter.'),
            'nim/nip.unique' => __('NIM/NIP sudah digunakan.'),
            'no_hp.string' => __('Nomor HP harus berupa teks.'),
            'no_hp.max' => __('Nomor HP tidak boleh lebih dari :max karakter.'),
            'prodi.string' => __('Program studi harus berupa teks.'),
            'prodi.max' => __('Program studi tidak boleh lebih dari :max karakter.'),
            'role_id.required' => __('Peran pengguna wajib dipilih.'),
            'role_id.integer' => __('Peran pengguna tidak valid.'),
            'role_id.exists' => __('Peran pengguna yang dipilih tidak ditemukan.'),
            'position.string' => __('Jabatan harus berupa teks.'),
            'position.max' => __('Jabatan tidak boleh lebih dari :max karakter.'),
            'password.required' => __('Kata sandi wajib diisi.'),
            'password.confirmed' => __('Konfirmasi kata sandi tidak cocok.'),
        ];
    }
}
