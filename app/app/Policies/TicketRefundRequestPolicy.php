<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Ticket;
use App\Models\User;

class TicketRefundRequestPolicy
{
    public function create(
        User $user,
        Ticket $ticket,
    ): bool {
        return $ticket->user_id === $user->id;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('platform-admin')
            || $user->can(
                PermissionName::OrdersView->value,
            );
    }

    public function approve(User $user): bool
    {
        return $user->can('platform-admin')
            || $user->can(
                PermissionName::OrdersRefund->value,
            );
    }

    public function reject(User $user): bool
    {
        return $user->can('platform-admin')
            || $user->can(
                PermissionName::OrdersRefund->value,
            );
    }
}