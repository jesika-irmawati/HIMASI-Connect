<?php

namespace App\Http\Requests\Announcement;

class UpdateAnnouncementRequest extends StoreAnnouncementRequest
{
    /**
     * Determine if the user is authorized to update the announcement.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('announcement.update');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['remove_image'] = ['sometimes', 'boolean'];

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
            'remove_image.boolean' => __('Pilihan hapus gambar tidak valid.'),
        ];
    }
}
