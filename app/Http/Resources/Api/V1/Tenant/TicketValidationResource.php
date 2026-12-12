<?php

namespace App\Http\Resources\Api\V1\Tenant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketValidationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $ticket = $this->relationLoaded('ticket')
            ? $this->ticket
            : null;

        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'result' => $this->result->value,
            'validated_at' => $this->validated_at?->toISOString(),
            'validation_device_id' => $this->validation_device_id,
            'validated_by' => $this->validated_by,
            'ticket' => $ticket ? [
                'id' => $ticket->id,
                'code' => $ticket->code,
                'status' => $ticket->status->value,
                'holder_name' => $ticket->holder_name,
            ] : null,
        ];
    }
}

/// No exponemos nunca validation_token.