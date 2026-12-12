<?php

namespace App\Http\Resources\Api\V1\Shared;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketRefundRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity_id' => $this->entity_id,
            'ticket_id' => $this->ticket_id,
            'user_id' => $this->user_id,
            'refund_id' => $this->refund_id,

            'status' => $this->status->value,

            'refund_percentage' => $this->refund_percentage,
            'requested_amount' => $this->requested_amount,
            'approved_amount' => $this->approved_amount,

            'reason' => $this->reason,
            'review_note' => $this->review_note,

            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
