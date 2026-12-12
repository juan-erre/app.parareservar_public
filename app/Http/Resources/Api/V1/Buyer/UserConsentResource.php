<?php

namespace App\Http\Resources\Api\V1\Buyer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserConsentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'user_id' => $this->user_id,
            'entity_id' => $this->entity_id,
            'activity_id' => $this->activity_id,

            'legal_document_id' => $this->legal_document_id,
            'consent_type' => $this->consent_type,

            'status' => $this->status->value,

            'document_version' => $this->document_version,
            'document_url' => $this->document_url,

            'granted_at' => $this->granted_at,
            'revoked_at' => $this->revoked_at,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
