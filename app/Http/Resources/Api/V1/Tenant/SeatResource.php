<?php

namespace App\Http\Resources\Api\V1\Tenant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'venue_section_id' => $this->venue_section_id,

            'row' => $this->row,
            'number' => $this->number,
            'label' => $this->label,

            'position_x' => $this->position_x,
            'position_y' => $this->position_y,

            'status' => $this->status->value,

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}