<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Reservation;
use App\Models\User;
use App\Tenancy\TenantContext;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            return false;
        }

        return $user->can(
            PermissionName::ReservationsView->value,
        );
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Reservation $reservation): bool
    {
        $tenantContext = app(TenantContext::class);

        // Comprador: conserva la autorización original.
        if (! $tenantContext->has()) {
            return (int) $reservation->user_id === (int) $user->id;
        }

        // Entidad: exige pertenencia y permiso de consulta.
        return (int) $reservation->entity_id === (int) $tenantContext->id()
            && $user->can(
                PermissionName::ReservationsView->value,
            );
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        // La cancelación sigue siendo exclusiva del comprador.
        if (app(TenantContext::class)->has()) {
            return false;
        }

        return (int) $reservation->user_id === (int) $user->id;
    }
}
