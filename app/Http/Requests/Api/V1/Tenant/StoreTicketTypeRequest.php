<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name_es' => [
                'required',
                'string',
                'max:150',
            ],

            'name_en' => ['prohibited'],
            'description_en' => ['prohibited'],

            'description_es' => [
                'nullable',
                'string',
            ],

            'status' => [
                'sometimes',
                Rule::enum(ActiveStatus::class),
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],

            'is_nominative' => [
                'sometimes',
                'boolean',
            ],

            'is_transferable' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}