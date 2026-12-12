<?php

namespace App\Http\Requests\Api\V1\Buyer;

use App\Models\ActivitySession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('guest_email')) {
            $this->merge([
                'guest_email' => mb_strtolower(
                    trim(
                        $this->string('guest_email')->toString(),
                    ),
                ),
            ]);
        }
    }

    public function rules(): array
    {
        /** @var ActivitySession $session */
        $session = $this->route('session');

        return [
            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*' => [
                'required',
                'array:session_ticket_type_id,quantity,session_seat_ids',
            ],

            'items.*.session_ticket_type_id' => [
                'required',
                'integer',
                Rule::exists('session_ticket_types', 'id')
                    ->where(
                        fn ($query) => $query
                            ->where(
                                'activity_session_id',
                                $session->id,
                            ),
                    ),
            ],

            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],

            'items.*.session_seat_ids' => [
                'sometimes',
                'array',
            ],

            'items.*.session_seat_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('session_seats', 'id')
                    ->where(
                        fn ($query) => $query
                            ->where(
                                'activity_session_id',
                                $session->id,
                            ),
                    ),
            ],

            'guest_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'guest_email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'guest_phone' => [
                'nullable',
                'string',
                'max:30',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                $items = $this->input('items', []);

                if (! is_array($items)) {
                    return;
                }

                foreach ($items as $index => $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $seatIds = $item['session_seat_ids'] ?? [];

                    if (! is_array($seatIds)) {
                        continue;
                    }

                    $quantity = isset($item['quantity'])
                        ? (int) $item['quantity']
                        : null;

                    if (
                        $seatIds !== []
                        && $quantity !== null
                        && count($seatIds) !== $quantity
                    ) {
                        $validator->errors()->add(
                            "items.{$index}.session_seat_ids",
                            'The number of selected seats must match the quantity.',
                        );
                    }
                }

                // Un usuario autenticado no necesita datos de invitado.
                if ($this->user() !== null) {
                    return;
                }

                if (! $this->filled('guest_name')) {
                    $validator->errors()->add(
                        'guest_name',
                        'The guest name is required.',
                    );
                }

                if (! $this->filled('guest_email')) {
                    $validator->errors()->add(
                        'guest_email',
                        'The guest email is required.',
                    );
                }
            },
        ];
    }
}
