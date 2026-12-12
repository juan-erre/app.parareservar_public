<?php

namespace App\Http\Resources\Api\V1\Tenant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SessionTicketTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'activity_session_id' => $this->activity_session_id,
            'ticket_type_id' => $this->ticket_type_id,

            'price' => $this->price,
            'tax_rate' => $this->tax_rate,
            'capacity' => $this->capacity,
            'min_quantity' => $this->min_quantity,
            'max_quantity' => $this->max_quantity,

            'sales_start_at' => $this->sales_start_at?->toISOString(),
            'sales_end_at' => $this->sales_end_at?->toISOString(),

            'status' => $this->status->value,

            'ticket_type' => $this->whenLoaded(
                'ticketType',
                fn () => [
                    'id' => $this->ticketType->id,
                    'name' => $this->ticketType->name_es,
                ],
            ),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}