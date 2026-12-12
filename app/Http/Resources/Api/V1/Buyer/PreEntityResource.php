<?php

namespace App\Http\Resources\Api\V1\Buyer;

use App\Enums\PreEntityStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PreEntityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'name' => $this->name,
            'legal_name' => $this->legal_name,
            'tax_id' => $this->tax_id,

            'email' => $this->email,
            'phone' => $this->phone,
            'website' => $this->website,

            'logo_url' => $this->logo
                ? Storage::disk('public')->url($this->logo)
                : null,

            'contact_person' => $this->contact_person,
            'notes' => $this->notes,

            'status' => $this->status instanceof PreEntityStatus
                ? $this->status->value
                : $this->status,

            'rejection_reason' => $this->rejection_reason,

            'entity_id' => $this->entity_id,

            'reviewed_at' => $this->reviewed_at,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}