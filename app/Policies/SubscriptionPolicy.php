<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Subscription;
use App\Models\User;
use App\Tenancy\TenantContext;

class SubscriptionPolicy
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $user->can(
            PermissionName::BillingView->value,
        );
    }

    public function view(
        User $user,
        Subscription $subscription,
    ): bool {
        return $this->belongsToCurrentTenant($subscription)
            && $user->can(
                PermissionName::BillingView->value,
            );
    }

    public function create(User $user): bool
    {
        return $user->can(
            PermissionName::BillingManage->value,
        );
    }

    public function update(
        User $user,
        Subscription $subscription,
    ): bool {
        return $this->belongsToCurrentTenant($subscription)
            && $user->can(
                PermissionName::BillingManage->value,
            );
    }

    private function belongsToCurrentTenant(
        Subscription $subscription,
    ): bool {
        return $subscription->entity_id
            === $this->tenantContext->id();
    }
}