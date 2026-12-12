<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends StoreUserRequest
{
    /**
     * Determine if the user is authorized to update the account.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $target = $this->route('managedUser');

        return $user !== null
            && $target instanceof User
            && $user->can('update', $target);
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
                Rule::unique('users', 'email')->ignore($this->route('managedUser')),
            ],
            'nim/nip' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'nim/nip')->ignore($this->route('managedUser')),
            ],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'prodi' => ['nullable', 'string', 'max:255'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'position' => ['nullable', 'string', 'max:255'],
        ];
    }
}
