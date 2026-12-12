<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\TicketType;
use App\Models\User;
use App\Tenancy\TenantContext;

class TicketTypePolicy
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::TicketTypesView->value);
    }

    public function view(User $user, TicketType $ticketType): bool
    {
        return $this->belongsToCurrentTenant($ticketType)
            && $user->can(PermissionName::TicketTypesView->value);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::TicketTypesCreate->value);
    }

    public function update(User $user, TicketType $ticketType): bool
    {
        return $this->belongsToCurrentTenant($ticketType)
            && $user->can(PermissionName::TicketTypesUpdate->value);
    }

    public function delete(User $user, TicketType $ticketType): bool
    {
        return $this->belongsToCurrentTenant($ticketType)
            && $user->can(PermissionName::TicketTypesDelete->value);
    }

    private function belongsToCurrentTenant(TicketType $ticketType): bool
    {
        return $this->tenantContext->has()
            && (int) $ticketType->entity_id === (int) $this->tenantContext->id();
    }
}
