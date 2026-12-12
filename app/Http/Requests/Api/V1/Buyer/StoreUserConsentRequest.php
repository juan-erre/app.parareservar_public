<?php

namespace App\Http\Requests\Api\V1\Buyer;

use App\Enums\ConsentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUserConsentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entity_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('entities', 'id'),
            ],

            'activity_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('activities', 'id'),
            ],

            'legal_document_id' => [
                'required',
                'integer',
                Rule::exists('legal_documents', 'id'),
            ],

            'consent_type' => [
                'required',
                Rule::enum(ConsentType::class),
            ],

            'metadata' => [
                'sometimes',
                'nullable',
                'array',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $activityId = $this->input('activity_id');
                $entityId = $this->input('entity_id');

                if ($activityId !== null && $entityId === null) {
                    $validator->errors()->add(
                        'entity_id',
                        'Es obligatorio indicar la entidad cuando se indica una actividad.',
                    );
                }
            },
        ];
    }
}
