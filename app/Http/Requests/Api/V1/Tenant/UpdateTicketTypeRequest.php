<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\SessionTicketType;
use App\Models\TicketType;

class UpdateTicketTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name_es' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],

            'name_en' => ['prohibited'],
            'description_en' => ['prohibited'],

            'description_es' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'status' => [
                'sometimes',
                Rule::prohibitedIf(
                    fn (): bool => $this->route('ticketType') instanceof TicketType
                        && SessionTicketType::withTrashed()
                            ->where('ticket_type_id', $this->route('ticketType')->id)
                            ->exists(),
                ),
                Rule::enum(ActiveStatus::class),
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],

            'is_nominative' => [
                'sometimes',
                'boolean',
            ],

            'is_transferable' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}