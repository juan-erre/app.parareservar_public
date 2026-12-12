<?php

namespace App\Http\Resources\Api\V1\Shared;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LegalDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity_id' => $this->entity_id,
            'is_global' => $this->entity_id === null,

            'type' => $this->type,
            'version' => $this->version,

            'title_es' => $this->title_es,
            'title_en' => $this->title_en,

            'url' => $this->url,
            'content_hash' => $this->content_hash,

            'status' => $this->status->value,
            'published_at' => $this->published_at,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}