<?php

namespace App\AuditResolvers;

use App\Models\ActivitySession;
use App\Models\Entity;
use App\Models\FeeType;
use App\Models\SessionTicketType;
use App\Models\TicketType;
use App\Models\Venue;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Contracts\Resolver;

class EntityIdResolver implements Resolver
{

    // Sirve para que el sistema de auditoría sepa automáticamente a qué entidad pertenece cualquier cambio que ocurra en el sistema, incluso si el modelo modificado no tiene un campo entity_id directo, sino que está conectado a través de relaciones.
    public static function resolve(
        Auditable $auditable = null,
    ): ?int {
        if ($auditable === null) {
            return null;
        }

        if ($auditable instanceof Entity) {
            return $auditable->getKey();
        }

        $attributes = $auditable->getAttributes();

        if (
            array_key_exists('entity_id', $attributes)
            && $attributes['entity_id'] !== null
        ) {
            return (int) $attributes['entity_id'];
        }

        if (
            $auditable instanceof ActivitySession
            || $auditable instanceof TicketType
        ) {
            return $auditable->activity?->entity_id;
        }

        if ($auditable instanceof SessionTicketType) {
            return $auditable
                ->activitySession
                ?->activity
                ?->entity_id;
        }

        if (
            $auditable instanceof Venue
            || $auditable instanceof FeeType
        ) {
            return $auditable->entity?->id;
        }

        return null;
    }
}