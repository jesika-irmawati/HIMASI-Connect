<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to create a role.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', Role::class);
    }

    /**
     * Normalise text input before validation.
     */
    protected function prepareForValidation(): void
    {
        $name = is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name');
        $description = is_string($this->input('description'))
            ? trim($this->input('description'))
            : $this->input('description');

        $this->merge([
            'name' => $name,
            'description' => $description === '' ? null : $description,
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
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::notIn(['Super User']),
                Rule::unique('roles', 'name'),
            ],
            'description' => ['nullable', 'string', 'max:255'],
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
            'name.required' => 'Nama peran wajib diisi.',
            'name.string' => 'Nama peran harus berupa teks.',
            'name.max' => 'Nama peran tidak boleh lebih dari :max karakter.',
            'name.not_in' => 'Nama peran “Super User” dicadangkan untuk peran sistem.',
            'name.unique' => 'Nama peran sudah digunakan.',
            'description.string' => 'Deskripsi peran harus berupa teks.',
            'description.max' => 'Deskripsi peran tidak boleh lebih dari :max karakter.',
        ];
    }
}
