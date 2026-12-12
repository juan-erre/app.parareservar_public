<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Entity;
use App\Models\User;
use App\Tenancy\TenantContext;

class EntityProfilePolicy
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function update(User $user, Entity $entity): bool
    {
        if (! $this->tenantContext->has()) {
            return false;
        }

        return (int) $entity->getKey() === $this->tenantContext->id()
            && $user->can(PermissionName::SettingsUpdate->value);
    }
}
