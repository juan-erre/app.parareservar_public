<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Ticket;
use App\Models\User;
use App\Tenancy\TenantContext;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            return true;
        }

        return $user->can(PermissionName::TicketsView->value);
    }

    public function view(User $user, Ticket $ticket): bool
    {
        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            return (int) $ticket->user_id === (int) $user->id;
        }

        return (int) $ticket->entity_id === (int) $tenantContext->id()
            && $user->can(PermissionName::TicketsView->value);
    }
}