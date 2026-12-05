<?php

namespace App\Http\Requests\Document;

class UpdateDocumentRequest extends StoreDocumentRequest
{
    /**
     * Determine if the user is authorized to update the document.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('document.update');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['file'] = [
            'nullable',
            'file',
            'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png',
            'max:10240',
        ];

        return $rules;
    }
}
