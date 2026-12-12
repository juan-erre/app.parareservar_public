<?php

namespace App\Http\Requests\Api\V1\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSeatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $section = $this->route('section');
        $seat = $this->route('seat');

        return [
            'row' => [
                'sometimes',
                'nullable',
                'string',
                'max:30',
            ],

            'number' => [
                'sometimes',
                'string',
                'max:30',

                Rule::unique('seats', 'number')
                    ->where(
                        'venue_section_id',
                        $section->id,
                    )
                    ->where(
                        'row',
                        $this->input(
                            'row',
                            $seat->row,
                        ),
                    )
                    ->ignore($seat->id),
            ],

            'label' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'position_x' => [
                'sometimes',
                'nullable',
                'numeric',
            ],

            'position_y' => [
                'sometimes',
                'nullable',
                'numeric',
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