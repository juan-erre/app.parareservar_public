<?php

namespace App\Policies;

use App\Models\ActivitySession;
use App\Models\User;
use App\Tenancy\TenantContext;

class ActivitySessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sessions.view');
    }

    public function view(User $user, ActivitySession $activitySession): bool
    {
        return $this->belongsToCurrentTenant($activitySession)
            && $user->can('sessions.view');
    }

    public function create(User $user): bool
    {
        return $user->can('sessions.create');
    }

    public function update(User $user, ActivitySession $activitySession): bool
    {
        return $this->belongsToCurrentTenant($activitySession)
            && $user->can('sessions.update');
    }

    public function delete(User $user, ActivitySession $activitySession): bool
    {
        return $this->belongsToCurrentTenant($activitySession)
            && $user->can('sessions.delete');
    }

    private function belongsToCurrentTenant(ActivitySession $activitySession): bool
    {
        return $activitySession->activity?->entity_id
            === app(TenantContext::class)->id();
    }
}