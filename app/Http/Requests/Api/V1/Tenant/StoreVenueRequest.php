<?php

namespace App\Http\Requests\Api\V1\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;

class StoreVenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $entity = $this->route('entity');

        return $entity !== null
            && Gate::allows('create', [\App\Models\Venue::class, $entity]);
    }

    public function rules(): array
    {
        return [
            'name_es' => ['required', 'string', 'max:200'],
            'name_en' => ['sometimes', 'required', 'string', 'max:200'],
            'description_es' => ['nullable', 'string'],
            'description_en' => ['sometimes', 'nullable', 'string'],
            'address' => ['nullable', 'string', 'max:255'],
            'address_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:150'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'province' => ['nullable', 'string', 'max:150'],
            'country' => ['sometimes', 'required', 'string', 'size:2'],
            'capacity' => ['nullable', 'integer', 'min:0'],

            'status' => [
                'sometimes',
                'string',
                Rule::in(['active', 'inactive']),
            ],

            'slug' => ['missing'],
            'entity_id' => ['missing'],
            'latitude' => ['missing'],
            'longitude' => ['missing'],
        ];
    }
}
