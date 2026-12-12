<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSessionTicketTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Activity $activity */
        $activity = $this->route('activity');

        return [
            'ticket_type_id' => [
                'required',
                'integer',
                Rule::exists('ticket_types', 'id')
                    ->where(
                        fn ($query) => $query
                            ->where('entity_id', $activity->entity_id)
                            ->where('status', 'active')
                    ),
            ],

            'price' => [
                'required',
                'numeric',
                Rule::in([0]),
            ],

            'tax_rate' => [
                'required',
                'numeric',
                Rule::in([0]),
            ],

            'capacity' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'min_quantity' => [
                'required',
                'integer',
                'min:1',
            ],

            'max_quantity' => [
                'nullable',
                'integer',
                'min:1',
                'gte:min_quantity',
            ],

            'sales_start_at' => [
                'nullable',
                'date',
            ],

            'sales_end_at' => [
                'nullable',
                'date',
                'after:sales_start_at',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'price.in' => 'El precio debe ser cero. Las entradas son gratuitas.',
            'tax_rate.in' => 'El impuesto debe ser cero. Las entradas son gratuitas.',
        ];
    }
}
