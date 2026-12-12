<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSessionTicketTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price' => [
                'sometimes',
                'numeric',
                Rule::in([0]),
            ],

            'tax_rate' => [
                'sometimes',
                'numeric',
                Rule::in([0]),
            ],

            'capacity' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
            ],

            'min_quantity' => [
                'sometimes',
                'integer',
                'min:1',
            ],

            'max_quantity' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
            ],

            'sales_start_at' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'sales_end_at' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'status' => [
                'sometimes',
                Rule::enum(ActiveStatus::class),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $sessionTicketType = $this->route('sessionTicketType');

                $minQuantity = $this->has('min_quantity')
                    ? (int) $this->input('min_quantity')
                    : (int) $sessionTicketType->min_quantity;

                $maxQuantity = $this->has('max_quantity')
                    ? $this->input('max_quantity')
                    : $sessionTicketType->max_quantity;

                if (
                    $maxQuantity !== null
                    && (int) $maxQuantity < $minQuantity
                ) {
                    $validator->errors()->add(
                        'max_quantity',
                        'La cantidad máxima debe ser mayor o igual que la mínima.',
                    );
                }
            },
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
