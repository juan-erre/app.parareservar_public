<?php

namespace App\Http\Requests\Api\V1\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVenueSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $venue = $this->route('venue');
        $section = $this->route('section');

        return [
            'name' => [
                'sometimes',
                'string',
                'max:150',
            ],

            'code' => [
                'sometimes',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('venue_sections', 'code')
                    ->where(
                        fn ($query) => $query->where(
                            'venue_id',
                            $venue->id,
                        )
                    )
                    ->ignore($section->id),
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'capacity' => [
                'sometimes',
                'nullable',
                'integer',
                'min:0',
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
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