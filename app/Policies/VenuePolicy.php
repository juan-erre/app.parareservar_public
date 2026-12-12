<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\User;
use App\Models\Venue;
use App\Tenancy\TenantContext;

class VenuePolicy
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $user->can(
            PermissionName::VenuesView->value,
        );
    }

    public function view(
        User $user,
        Venue $venue,
    ): bool {
        return $venue->entity_id === $this->tenantContext->id()
            && $user->can(
                PermissionName::VenuesView->value,
            );
    }

    public function create(User $user): bool
    {
        return $user->can(
            PermissionName::VenuesCreate->value,
        );
    }

    public function update(
        User $user,
        Venue $venue,
    ): bool {
        return $venue->entity_id === $this->tenantContext->id()
            && $user->can(
                PermissionName::VenuesUpdate->value,
            );
    }

    public function delete(
        User $user,
        Venue $venue,
    ): bool {
        return $venue->entity_id === $this->tenantContext->id()
            && $user->can(
                PermissionName::VenuesDelete->value,
            );
    }
}