<?php

namespace App\Http\Requests\Api\V1\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;

class UpdateVenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $venue = $this->route('venue');

        return $venue !== null
            && Gate::allows('update', $venue);
    }

    public function rules(): array
    {
        return [
            'name_es' => ['sometimes', 'required', 'string', 'max:200'],
            'name_en' => ['sometimes', 'required', 'string', 'max:200'],
            'description_es' => ['sometimes', 'nullable', 'string'],
            'description_en' => ['sometimes', 'nullable', 'string'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'address_2' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:150'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'province' => ['sometimes', 'nullable', 'string', 'max:150'],
            'country' => ['sometimes', 'required', 'string', 'size:2'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:0'],

            'status' => [
                'sometimes',
                'string',
                Rule::in(['active', 'inactive']),
            ],
        ];
    }
}
