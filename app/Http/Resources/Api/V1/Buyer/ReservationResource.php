<?php

namespace App\Http\Resources\Api\V1\Buyer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'entity_id' => $this->entity_id,
            'activity_id' => $this->activity_id,
            'activity_session_id' => $this->activity_session_id,

            'activity' => $this->when(
                $this->relationLoaded('activity') && $this->activity,
                fn () => [
                    'id' => $this->activity->id,
                    'name' => $this->activity->name_es,
                ],
            ),

            'session' => $this->when(
                $this->relationLoaded('activitySession')
                    && $this->activitySession,
                fn () => [
                    'id' => $this->activitySession->id,
                    'starts_at' => $this->activitySession->starts_at
                        ?->toISOString(),
                ],
            ),

            'status' => $this->status->value,

            'expires_at' => $this->expires_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'expired_at' => $this->expired_at?->toISOString(),

            'items' => $this->whenLoaded(
                'items',
                fn () => $this->items->map(
                    fn ($item) => [
                        'id' => $item->id,

                        'session_ticket_type_id' =>
                            $item->session_ticket_type_id,

                        'ticket_type' =>
                            $item->relationLoaded('sessionTicketType')
                            && $item->sessionTicketType?->relationLoaded(
                                'ticketType',
                            )
                                ? [
                                    'name' => $item->sessionTicketType
                                        ->ticketType
                                        ?->name_es,
                                ]
                                : null,

                        'quantity' => $item->quantity,

                        'seats' => $item->relationLoaded('seats')
                            ? $item->seats->map(
                                fn ($reservationSeat) => [
                                    'id' => $reservationSeat->id,
                                    'session_seat_id' =>
                                        $reservationSeat->session_seat_id,

                                    'seat' =>
                                        $reservationSeat->relationLoaded(
                                            'sessionSeat',
                                        )
                                        && $reservationSeat->sessionSeat
                                            ?->relationLoaded('seat')
                                            ? $reservationSeat
                                                ->sessionSeat
                                                ->seat
                                                ?->only(['id'])
                                            : null,
                                ],
                            )->values()
                            : [],
                    ],
                )->values(),
            ),

            // Solo se devuelve en la respuesta de creación de una
            // reserva de invitado, nunca en el historial.
            'checkout_token' => $this->when(
                filled($this->getAttribute('checkout_token_plain')),
                fn () => $this->getAttribute('checkout_token_plain'),
            ),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
