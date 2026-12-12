<?php 

namespace App\Http\Requests\Api\V1\Shared;

use App\Enums\LegalDocumentStatus;
use App\Enums\PermissionName;
use App\Models\Entity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\LegalDocumentType;

class StoreLegalDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => [
                'required',
                Rule::enum(LegalDocumentType::class),
            ],

            'version' => [
                'required',
                'string',
                'max:50',
            ],

            'title_es' => [
                'required',
                'string',
                'max:200',
            ],

            'title_en' => [
                'sometimes',
                'string',
                'max:200',
            ],

            'url' => [
                'nullable',
                'string',
                'max:500',
                'url',
            ],

            'content_hash' => [
                'nullable',
                'string',
                'max:128',
            ],

            'status' => [
                'sometimes',
                Rule::enum(LegalDocumentStatus::class),
            ],

            'published_at' => [
                'nullable',
                'date',
            ],
        ];
    }
}