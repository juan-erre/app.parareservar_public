<?php

namespace App\Http\Requests\Api\V1\Buyer;

use App\Support\EntityData;
use Illuminate\Foundation\Http\FormRequest;

class StorePreEntityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(
            EntityData::normalize(
                $this->only([
                    'name',
                    'legal_name',
                    'tax_id',
                    'email',
                    'phone',
                    'website',
                    'contact_person',
                ]),
            ),
        );
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                ...EntityData::nameRules(),
            ],

            'legal_name' => [
                'sometimes',
                'nullable',
                ...EntityData::legalNameRules(),
            ],

            'tax_id' => [
                'sometimes',
                'nullable',
                ...EntityData::taxIdRules(),
            ],

            'email' => [
                'sometimes',
                'nullable',
                ...EntityData::emailRules(),
            ],

            'phone' => [
                'sometimes',
                'nullable',
                ...EntityData::phoneRules(),
            ],

            'website' => [
                'sometimes',
                'nullable',
                ...EntityData::websiteRules(),
            ],

            'contact_person' => [
                'sometimes',
                'nullable',
                ...EntityData::contactPersonRules(),
            ],

            'logo' => [
                'sometimes',
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return array_merge(
            EntityData::messages(),
            [
                'logo.image' => 'El logo debe ser una imagen.',
                'logo.mimes' => 'El logo debe estar en formato JPG, JPEG, PNG o WEBP.',
                'logo.max' => 'El logo no puede superar los 5 MB.',
                'notes.string' => 'Las notas deben tener un formato de texto válido.',
            ],
        );
    }
}