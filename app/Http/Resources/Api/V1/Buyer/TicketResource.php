<?php

namespace App\Http\Resources\Api\V1\Buyer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'code' => $this->code,
            'status' => $this->status->value,

            'entity_id' => $this->entity_id,
            'user_id' => $this->user_id,
            'order_id' => $this->order_id,
            'order_item_id' => $this->order_item_id,

            'activity_id' => $this->activity_id,
            'activity_session_id' => $this->activity_session_id,
            'session_ticket_type_id' => $this->session_ticket_type_id,
            'session_seat_id' => $this->session_seat_id,

            'holder' => [
                'name' => $this->holder_name,
                'email' => $this->holder_email,
                'phone' => $this->holder_phone,
            ],

            'issued_at' => $this->issued_at?->toISOString(),
            'used_at' => $this->used_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'refunded_at' => $this->refunded_at?->toISOString(),

            // validation_token nunca se expone.
        ];
    }
}