<?php

namespace App\Http\Requests\Activity;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to manage activity tasks.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('activity.task.manage');
    }

    /**
     * Normalise text and optional date input before validation.
     */
    protected function prepareForValidation(): void
    {
        $description = is_string($this->input('description'))
            ? trim($this->input('description'))
            : $this->input('description');

        $this->merge([
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'description' => $description === '' ? null : $description,
            'start_date' => $this->input('start_date') === '' ? null : $this->input('start_date'),
            'due_date' => $this->input('due_date') === '' ? null : $this->input('due_date'),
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
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query->where('is_active', true)
                ),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['nullable', 'date'],
            'due_date' => [
                'nullable',
                'date',
                Rule::when($this->filled('start_date'), ['after_or_equal:start_date']),
            ],
            'status' => ['required', Rule::in(Task::STATUSES)],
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
            'user_id.required' => __('Penanggung jawab tugas wajib dipilih.'),
            'user_id.integer' => __('Penanggung jawab tugas tidak valid.'),
            'user_id.exists' => __('Penanggung jawab tugas harus pengguna aktif.'),
            'title.required' => __('Judul tugas wajib diisi.'),
            'title.string' => __('Judul tugas harus berupa teks.'),
            'title.max' => __('Judul tugas tidak boleh lebih dari :max karakter.'),
            'description.string' => __('Deskripsi tugas harus berupa teks.'),
            'description.max' => __('Deskripsi tugas tidak boleh lebih dari :max karakter.'),
            'start_date.date' => __('Tanggal mulai harus berupa tanggal yang valid.'),
            'due_date.date' => __('Tanggal tenggat harus berupa tanggal yang valid.'),
            'due_date.after_or_equal' => __('Tanggal tenggat tidak boleh sebelum tanggal mulai.'),
            'status.required' => __('Status tugas wajib dipilih.'),
            'status.in' => __('Status tugas tidak valid.'),
        ];
    }
}
