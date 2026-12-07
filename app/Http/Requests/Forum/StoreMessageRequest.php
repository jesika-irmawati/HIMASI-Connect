<?php

namespace App\Http\Requests\Forum;

use App\Models\Discussion;
use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to reply to the discussion.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $discussion = $this->route('discussion');

        return $user !== null
            && $discussion instanceof Discussion
            && $user->can('reply', $discussion);
    }

    /**
     * Normalise the reply body before validation.
     */
    protected function prepareForValidation(): void
    {
        $body = $this->input('body');

        if (! is_string($body)) {
            return;
        }

        $this->merge([
            'body' => trim($body),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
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
            'body.required' => 'Isi tanggapan wajib diisi.',
            'body.string' => 'Isi tanggapan harus berupa teks.',
            'body.max' => 'Isi tanggapan tidak boleh lebih dari :max karakter.',
        ];
    }
}
