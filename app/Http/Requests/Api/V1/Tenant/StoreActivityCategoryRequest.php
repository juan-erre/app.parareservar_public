<?php

namespace App\Http\Requests\Api\V1\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parent_id' => [
                'required',
                'integer',
                Rule::exists('activity_categories', 'id')
                    ->whereNull('entity_id')
                    ->whereNull('parent_id')
                    ->where('status', 'active'),
            ],

            'name_es' => [
                'required',
                'string',
                'max:150',
            ],

            'description_es' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'status' => [
                'sometimes',
                'string',
                Rule::in([
                    'active',
                    'inactive',
                ]),
            ],
        ];
    }
}