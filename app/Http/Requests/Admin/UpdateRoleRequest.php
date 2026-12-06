<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends StoreRoleRequest
{
    /**
     * Determine if the user is authorized to update the role.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $role = $this->route('role');

        return $user !== null
            && $role instanceof Role
            && $user->can('update', $role);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $role = $this->route('role');

        if ($role instanceof Role && ($role->isSystem() || $role->name === 'Super User')) {
            return [
                'description' => ['nullable', 'string', 'max:255'],
            ];
        }

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::notIn(['Super User']),
                Rule::unique('roles', 'name')->ignore($role),
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
