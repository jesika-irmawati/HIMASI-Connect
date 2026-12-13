<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalise the login identifier before validation.
     */
    protected function prepareForValidation(): void
    {
        $login = $this->input('login');

        if (! is_string($login)) {
            return;
        }

        $login = trim($login);

        if (str_contains($login, '@')) {
            $login = Str::lower($login);
        }

        $this->merge(['login' => $login]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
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
            'login.required' => __('Kolom email atau NIM/NIP wajib diisi.'),
            'login.string' => __('Kolom email atau NIM/NIP harus berupa teks.'),
            'login.max' => __('Kolom email atau NIM/NIP tidak boleh lebih dari :max karakter.'),
            'password.required' => __('Kolom kata sandi wajib diisi.'),
            'password.string' => __('Kolom kata sandi harus berupa teks.'),
            'remember.boolean' => __('Pilihan ingat saya tidak valid.'),
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            $this->loginField() => $this->string('login')->toString(),
            'password' => $this->string('password')->toString(),
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => __('auth.throttle', ['seconds' => $seconds]),
        ]);
    }

    /**
     * Determine whether the login identifier is an email or a NIM.
     */
/**
 * Determine whether the login identifier is an email or a NIM/NIP.
 */
protected function loginField(): string
{
    return str_contains($this->string('login')->toString(), '@')
        ? 'email'
        : 'nim_nip';
}
    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower($this->string('login')->toString()).'|'.$this->ip()
        );
    }
}
