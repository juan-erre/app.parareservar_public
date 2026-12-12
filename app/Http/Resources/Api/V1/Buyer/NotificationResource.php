<?php

namespace App\Http\Resources\Api\V1\Buyer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $id = $this->resource->getRawOriginal('id');
        $type = $this->resource->getRawOriginal('type');
        $readAt = $this->resource->getAttribute('read_at');

        return [
            'id' => $id,
            'type' => $type,
            'data' => $this->resource->getAttribute('data'),

            'read_at' => $readAt?->toISOString(),
            'is_read' => $readAt !== null,

            'created_at' => $this->resource
                ->getAttribute('created_at')
                ?->toISOString(),

            'updated_at' => $this->resource
                ->getAttribute('updated_at')
                ?->toISOString(),
        ];
    }
}