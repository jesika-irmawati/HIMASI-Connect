<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRolePermissionsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to map permissions to the role.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $role = $this->route('role');

        return $user !== null
            && $role instanceof Role
            && $user->can('assignPermission', $role);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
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
            'permissions.array' => __('Daftar hak akses tidak valid.'),
            'permissions.*.integer' => __('Hak akses yang dipilih tidak valid.'),
            'permissions.*.distinct' => __('Hak akses yang dipilih tidak boleh duplikat.'),
            'permissions.*.exists' => __('Hak akses yang dipilih tidak ditemukan.'),
        ];
    }
}
