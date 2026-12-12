<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Models\ActivityCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivityCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var ActivityCategory|null $category */
        $category = $this->route('category');

        return [
            'parent_id' => [
                'prohibited',
            ],

            'name_es' => [
                'sometimes',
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
                Rule::prohibitedIf(
                    fn (): bool => $category instanceof ActivityCategory
                        && $category->activities()->exists(),
                ),
                Rule::in([
                    'active',
                    'inactive',
                ]),
            ],
        ];
    }
}