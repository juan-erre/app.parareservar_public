<?php

namespace App\Http\Resources\Api\V1\Shared;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Es una clase de transformación reutilizable que centraliza cómo se exponen los datos del usuario hacia el exterior, evitando duplicar código de serialización en múltiples controladores y garantizando que el formato JSON sea siempre idéntico en toda la API.
// Este recurso permitirá devolver el mismo formato de usuario desde el inicio de sesión, el perfil personal y la administración global, evitando duplicar la serialización.
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->formatted_phone,
            'photo' => $this->photo,
            'status' => $this->status?->value,
            'locale' => $this->locale?->value,
            'is_platform_admin' => (bool) $this->is_platform_admin,

            'entities' => $this->whenLoaded(
                'entities',
                fn (): array => $this->entities
                    ->map(fn ($entity): array => [
                        'id' => $entity->id,
                        'name' => $entity->name,
                        'slug' => $entity->slug,
                        'status' => $entity->status?->value,
                        'membership_status' => $entity->pivot->status?->value,
                    ])
                    ->values()
                    ->all(),
            ),
        ];
    }
}

