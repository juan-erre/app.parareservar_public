<?php

namespace App\Http\Requests\Api\V1\Shared;

use App\Enums\LegalDocumentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\LegalDocumentType;

class UpdateLegalDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => [
                'sometimes',
                Rule::enum(LegalDocumentType::class),
            ],

            'version' => [
                'sometimes',
                'string',
                'max:50',
            ],

            'title_es' => [
                'sometimes',
                'string',
                'max:200',
            ],

            'title_en' => [
                'sometimes',
                'string',
                'max:200',
            ],

            'url' => [
                'sometimes',
                'nullable',
                'string',
                'max:500',
                'url',
            ],

            'content_hash' => [
                'sometimes',
                'nullable',
                'string',
                'max:128',
            ],

            'status' => [
                'sometimes',
                Rule::enum(LegalDocumentStatus::class),
            ],

            'published_at' => [
                'sometimes',
                'nullable',
                'date',
            ],
        ];
    }
}