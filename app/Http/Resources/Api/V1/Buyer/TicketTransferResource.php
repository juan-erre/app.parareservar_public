<?php

namespace App\Http\Resources\Api\V1\Buyer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketTransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'from_user' => $this->when(
                $this->relationLoaded('fromUser')
                    && $this->fromUser,
                fn () => [
                    'id' => $this->fromUser->id,
                    'name' => $this->fromUser->name,
                    'email' => $this->fromUser->email,
                ],
            ),

            'to_user' => $this->when(
                $this->relationLoaded('toUser')
                    && $this->toUser,
                fn () => [
                    'id' => $this->toUser->id,
                    'name' => $this->toUser->name,
                    'email' => $this->toUser->email,
                ],
            ),

            'to_email' => $this->to_email,
            'status' => $this->status->value,
            'expires_at' => $this->expires_at?->toISOString(),
            'accepted_at' => $this->accepted_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}