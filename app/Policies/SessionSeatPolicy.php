<?php

namespace App\Policies;

use App\Models\SessionSeat;
use App\Models\User;
use App\Tenancy\TenantContext;

class SessionSeatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sessions.view');
    }

    public function view(User $user, SessionSeat $sessionSeat): bool
    {
        return $this->belongsToCurrentTenant($sessionSeat)
            && $user->can('sessions.view');
    }

    public function create(User $user): bool
    {
        return $user->can('sessions.create');
    }

    public function update(User $user, SessionSeat $sessionSeat): bool
    {
        return $this->belongsToCurrentTenant($sessionSeat)
            && $user->can('sessions.update');
    }

    public function delete(User $user, SessionSeat $sessionSeat): bool
    {
        return $this->belongsToCurrentTenant($sessionSeat)
            && $user->can('sessions.delete');
    }

    private function belongsToCurrentTenant(SessionSeat $sessionSeat): bool
    {
        return $sessionSeat->activitySession?->activity?->entity_id
            === app(TenantContext::class)->id();
    }
}