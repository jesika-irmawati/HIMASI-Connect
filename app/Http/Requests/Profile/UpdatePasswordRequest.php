<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password as PasswordRule;

class UpdatePasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to change their own password.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('profile.change-password');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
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
            'current_password.required' => __('Kata sandi saat ini wajib diisi.'),
            'current_password.string' => __('Kata sandi saat ini harus berupa teks.'),
            'current_password.current_password' => __('Kata sandi saat ini tidak sesuai.'),
            'password.required' => __('Kata sandi baru wajib diisi.'),
            'password.string' => __('Kata sandi baru harus berupa teks.'),
            'password.confirmed' => __('Konfirmasi kata sandi baru tidak cocok.'),
            'password.different' => __('Kata sandi baru harus berbeda dari kata sandi saat ini.'),
            'password.min' => __('Kata sandi baru minimal :min karakter.'),
        ];
    }
}
