<?php

namespace App\Http\Requests\Activity;

use Illuminate\Validation\Rule;

class UpdateActivityRequest extends StoreActivityRequest
{
    /**
     * Determine if the user is authorized to update the activity.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('activity.update');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['image'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        $rules['remove_image'] = ['sometimes', 'boolean'];
        $rules['voting_id'] = [
            'nullable',
            'integer',
            'exists:votings,id',
            Rule::unique('activities', 'voting_id')->ignore($this->route('activity')),
        ];

        return $rules;
    }

    /**
     * Get custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'remove_image.boolean' => 'Pilihan hapus gambar tidak valid.',
        ];
    }
}
