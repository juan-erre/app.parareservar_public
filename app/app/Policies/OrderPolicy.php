<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\User;
use App\Tenancy\TenantContext;

class OrderPolicy
{
    public function create(
        User $user,
        Reservation $reservation,
    ): bool {
        return (int) $reservation->user_id === (int) $user->id;
    }

    public function viewAny(User $user): bool
    {
        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            return false;
        }

        return $user->can(PermissionName::OrdersView->value);
    }

    public function view(User $user, Order $order): bool
    {
        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            return (int) $order->user_id === (int) $user->id;
        }

        return (int) $order->entity_id === (int) $tenantContext->id()
            && $user->can(PermissionName::OrdersView->value);
    }
}