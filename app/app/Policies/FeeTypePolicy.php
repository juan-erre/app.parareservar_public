<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\FeeType;
use App\Models\User;
use App\Tenancy\TenantContext;

class FeeTypePolicy
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::FeeTypesView->value);
    }

    public function view(User $user, FeeType $feeType): bool
    {
        return $this->belongsToCurrentTenant($feeType)
            && $user->can(PermissionName::FeeTypesView->value);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::FeeTypesCreate->value);
    }

    public function update(User $user, FeeType $feeType): bool
    {
        return $this->belongsToCurrentTenant($feeType)
            && $user->can(PermissionName::FeeTypesUpdate->value);
    }

    public function delete(User $user, FeeType $feeType): bool
    {
        return $this->belongsToCurrentTenant($feeType)
            && $user->can(PermissionName::FeeTypesDelete->value);
    }

    private function belongsToCurrentTenant(FeeType $feeType): bool
    {
        return $feeType->entity_id === $this->tenantContext->id();
    }
}