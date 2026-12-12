<?php

namespace App\Http\Requests\Api\V1\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSeatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $section = $this->route('section');

        return [
            'row' => [
                'nullable',
                'string',
                'max:30',
            ],

            'number' => [
                'required',
                'string',
                'max:30',

                Rule::unique('seats', 'number')
                    ->where(
                        'venue_section_id',
                        $section->id,
                    )
                    ->where(
                        'row',
                        $this->input('row'),
                    ),
            ],

            'label' => [
                'nullable',
                'string',
                'max:100',
            ],

            'position_x' => [
                'nullable',
                'numeric',
            ],

            'position_y' => [
                'nullable',
                'numeric',
            ],
        ];
    }
}