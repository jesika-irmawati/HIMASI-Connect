<?php

namespace App\Http\Requests\Voting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVotingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to create a voting.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('voting.create')
            && $user->isKetuaOrWakilKetua();
    }

    /**
     * Normalise text input before validation.
     */
    protected function prepareForValidation(): void
    {
        $options = $this->input('options');
        $normalisedOptions = [];

        if (is_array($options)) {
            foreach ($options as $option) {
                if (! is_array($option)) {
                    $normalisedOptions[] = $option;

                    continue;
                }

                $name = is_string($option['name'] ?? null)
                    ? trim($option['name'])
                    : ($option['name'] ?? null);

                $description = is_string($option['description'] ?? null)
                    ? trim($option['description'])
                    : ($option['description'] ?? null);

                if (($name === null || $name === '') && ($description === null || $description === '')) {
                    continue;
                }

                $normalisedOptions[] = [
                    'name' => $name,
                    'description' => $description === '' ? null : $description,
                ];
            }
        }

        $this->merge([
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'question' => is_string($this->input('question')) ? trim($this->input('question')) : $this->input('question'),
            'discussion_id' => $this->input('discussion_id') === '' ? null : $this->input('discussion_id'),
            'options' => is_array($options) ? array_values($normalisedOptions) : $options,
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
            'title' => ['required', 'string', 'max:255'],
            'question' => ['required', 'string', 'max:5000'],
            'discussion_id' => [
                'nullable',
                'integer',
                'exists:discussions,id',
                Rule::unique('votings', 'discussion_id'),
            ],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'options' => ['required', 'array', 'min:2', 'max:10'],
            'options.*.name' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'options.*.description' => ['nullable', 'string', 'max:1000'],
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
            'title.required' => __('Judul voting wajib diisi.'),
            'title.string' => __('Judul voting harus berupa teks.'),
            'title.max' => __('Judul voting tidak boleh lebih dari :max karakter.'),
            'question.required' => __('Pertanyaan voting wajib diisi.'),
            'question.string' => __('Pertanyaan voting harus berupa teks.'),
            'question.max' => __('Pertanyaan voting tidak boleh lebih dari :max karakter.'),
            'discussion_id.integer' => __('Diskusi terkait tidak valid.'),
            'discussion_id.exists' => __('Diskusi terkait tidak ditemukan.'),
            'discussion_id.unique' => __('Diskusi tersebut sudah memiliki voting.'),
            'starts_at.required' => __('Waktu mulai wajib diisi.'),
            'starts_at.date' => __('Waktu mulai harus berupa tanggal yang valid.'),
            'ends_at.required' => __('Waktu selesai wajib diisi.'),
            'ends_at.date' => __('Waktu selesai harus berupa tanggal yang valid.'),
            'ends_at.after' => __('Waktu selesai harus setelah waktu mulai.'),
            'options.required' => __('Pilihan jawaban wajib diisi.'),
            'options.array' => __('Pilihan jawaban tidak valid.'),
            'options.min' => __('Voting harus memiliki minimal :min pilihan jawaban.'),
            'options.max' => __('Voting tidak boleh memiliki lebih dari :max pilihan jawaban.'),
            'options.*.name.required' => __('Nama pilihan wajib diisi.'),
            'options.*.name.string' => __('Nama pilihan harus berupa teks.'),
            'options.*.name.max' => __('Nama pilihan tidak boleh lebih dari :max karakter.'),
            'options.*.name.distinct' => __('Nama pilihan tidak boleh sama.'),
            'options.*.description.string' => __('Deskripsi pilihan harus berupa teks.'),
            'options.*.description.max' => __('Deskripsi pilihan tidak boleh lebih dari :max karakter.'),
        ];
    }
}
