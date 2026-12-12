<?php

namespace App\Http\Resources\Api\V1\Tenant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity_id' => $this->entity_id,

            'name_es' => $this->name_es,
            'name_en' => $this->name_en,
            'slug' => $this->slug,

            'short_description_es' => $this->short_description_es,
            'short_description_en' => $this->short_description_en,

            'description_es' => $this->description_es,
            'description_en' => $this->description_en,

            'image' => $this->image,
            'publication_url' => $this->publication_url,
            'performer' => $this->performer,

            'booking_type' => $this->booking_type->value,
            'status' => $this->status->value,
            'visibility' => $this->visibility->value,

            'published_at' => $this->published_at?->toISOString(),

            'categories' => $this->whenLoaded(
                'categories',
                fn () => $this->categories
                    ->map(fn ($category) => [
                        'id' => $category->id,
                        'name_es' => $category->name_es,
                        'name_en' => $category->name_en,
                        'slug' => $category->slug,
                        'entity_id' => $category->entity_id,
                    ])
                    ->values()
            ),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
