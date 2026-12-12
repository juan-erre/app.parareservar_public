<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\SessionSeatStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSessionSeatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var \App\Models\ActivitySession $session */
        $session = $this->route('session');

        return [
            'session_ticket_type_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('session_ticket_types', 'id')
                    ->where(
                        fn ($query) => $query->where(
                            'activity_session_id',
                            $session->id,
                        ),
                    ),
            ],

            'status' => [
                'sometimes',
                Rule::in([
                    SessionSeatStatus::Available->value,
                    SessionSeatStatus::Blocked->value,
                ]),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $sessionSeat = $this->route('sessionSeat');

                if ($sessionSeat === null) {
                    return;
                }

                $currentStatus = $sessionSeat->status instanceof SessionSeatStatus
                    ? $sessionSeat->status->value
                    : (string) $sessionSeat->status;

                if (! in_array($currentStatus, ['reserved', 'sold'], true)) {
                    return;
                }

                foreach ([
                    'status',
                    'session_ticket_type_id',
                ] as $field) {
                    if ($this->exists($field)) {
                        $validator->errors()->add(
                            $field,
                            'No se puede modificar una plaza que está reservada o vendida.',
                        );
                    }
                }
            },
        ];
    }
}
