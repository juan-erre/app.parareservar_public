<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\SessionTicketType;
use App\Models\User;
use App\Tenancy\TenantContext;

class SessionTicketTypePolicy
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->tenantContext->has()
            && $user->can(PermissionName::SessionTicketTypesView->value);
    }

    public function view(
        User $user,
        SessionTicketType $sessionTicketType,
    ): bool {
        return $this->belongsToCurrentTenant($sessionTicketType)
            && $user->can(PermissionName::SessionTicketTypesView->value);
    }

    public function create(User $user): bool
    {
        return $this->tenantContext->has()
            && $user->can(PermissionName::SessionTicketTypesCreate->value);
    }

    public function update(
        User $user,
        SessionTicketType $sessionTicketType,
    ): bool {
        return $this->belongsToCurrentTenant($sessionTicketType)
            && $user->can(PermissionName::SessionTicketTypesUpdate->value);
    }

    public function delete(
        User $user,
        SessionTicketType $sessionTicketType,
    ): bool {
        return $this->belongsToCurrentTenant($sessionTicketType)
            && $user->can(PermissionName::SessionTicketTypesDelete->value);
    }

    private function belongsToCurrentTenant(
        SessionTicketType $sessionTicketType,
    ): bool {
        return $this->tenantContext->has()
            && (int) $sessionTicketType->activitySession?->activity?->entity_id
                === (int) $this->tenantContext->id();
    }
}