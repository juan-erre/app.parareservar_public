<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Entity;
use App\Models\TicketType;
use App\Tenancy\TenantContext;
use Illuminate\Validation\ValidationException;

class TicketTypeService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    /**
     * Se conserva temporalmente por compatibilidad con la API,
     * pero ya no se permite crear tipos de entrada manualmente.
     */
    public function create(Activity $activity, array $data): TicketType
    {
        if ((int) $activity->entity_id !== (int) $this->tenantContext->id()) {
            abort(404);
        }

        throw ValidationException::withMessages([
            'ticket_type' =>
                'Los tipos de entrada se gestionan automáticamente por el sistema.',
        ]);
    }

    /**
     * No se permite crear tipos de entrada desde la gestión de la entidad.
     */
    public function createForEntity(Entity $entity, array $data): TicketType
    {
        $this->ensureEntityBelongsToTenant($entity);

        throw ValidationException::withMessages([
            'ticket_type' =>
                'Los tipos de entrada se gestionan automáticamente por el sistema.',
        ]);
    }

    /**
     * Los tipos de entrada no se pueden modificar manualmente.
     */
    public function update(
        TicketType $ticketType,
        array $data,
    ): TicketType {
        $this->ensureTicketTypeBelongsToTenant($ticketType);

        throw ValidationException::withMessages([
            'ticket_type' =>
                'No se permite modificar el tipo de entrada gratuito del sistema.',
        ]);
    }

    /**
     * Los tipos de entrada no se pueden eliminar manualmente.
     */
    public function delete(TicketType $ticketType): void
    {
        $this->ensureTicketTypeBelongsToTenant($ticketType);

        throw ValidationException::withMessages([
            'ticket_type' =>
                'No se permite eliminar el tipo de entrada gratuito del sistema.',
        ]);
    }

    private function ensureEntityBelongsToTenant(Entity $entity): void
    {
        if (
            (int) $entity->id
            !== (int) $this->tenantContext->id()
        ) {
            abort(404);
        }
    }

    private function ensureTicketTypeBelongsToTenant(
        TicketType $ticketType,
    ): void {
        if (
            (int) $ticketType->entity_id
            !== (int) $this->tenantContext->id()
        ) {
            abort(404);
        }
    }
}
