<?php

namespace App\Http\Resources\Api\V1\Tenant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SessionSeatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'activity_session_id' => $this->activity_session_id,
            'seat_id' => $this->seat_id,
            'session_ticket_type_id' => $this->session_ticket_type_id,
            'status' => $this->status->value,

            'seat' => $this->whenLoaded('seat', fn () => [
                'id' => $this->seat->id,
            ]),

            'session_ticket_type' => $this->whenLoaded(
                'sessionTicketType',
                fn () => [
                    'id' => $this->sessionTicketType->id,
                    'ticket_type_id' => $this->sessionTicketType->ticket_type_id,
                ],
            ),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}