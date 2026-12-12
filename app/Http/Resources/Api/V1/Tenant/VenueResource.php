<?php

namespace App\Http\Resources\Api\V1\Tenant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VenueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity_id' => $this->entity_id,

            'name_es' => $this->name_es,
            'name_en' => $this->name_en,
            'slug' => $this->slug,

            'description_es' => $this->description_es,
            'description_en' => $this->description_en,

            'address' => $this->address,
            'address_2' => $this->address_2,
            'city' => $this->city,
            'postal_code' => $this->postal_code,
            'province' => $this->province,
            'country' => $this->country,

            'latitude' => $this->latitude,
            'longitude' => $this->longitude,

            'capacity' => $this->capacity,
            'status' => $this->status->value,

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}