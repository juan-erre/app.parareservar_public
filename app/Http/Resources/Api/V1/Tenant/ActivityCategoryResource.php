<?php

namespace App\Http\Resources\Api\V1\Tenant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity_id' => $this->entity_id,
            'parent_id' => $this->parent_id,

            'name_es' => $this->name_es,
            'name_en' => $this->name_en,
            'slug' => $this->slug,

            'description_es' => $this->description_es,
            'description_en' => $this->description_en,

            'status' => $this->status->value,
            'sort_order' => $this->sort_order,

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}