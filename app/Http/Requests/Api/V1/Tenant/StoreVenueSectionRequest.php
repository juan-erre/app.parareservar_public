<?php

namespace App\Http\Requests\Api\V1\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVenueSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $venue = $this->route('venue');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('venue_sections', 'code')
                    ->where(
                        fn ($query) => $query->where(
                            'venue_id',
                            $venue->id,
                        )
                    ),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'capacity' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],
        ];
    }
}