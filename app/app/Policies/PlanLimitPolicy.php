<?php

namespace App\Policies;

use App\Models\PlanLimit;
use App\Models\User;

class PlanLimitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function view(User $user, PlanLimit $planLimit): bool
    {
        return $user->is_platform_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function update(User $user, PlanLimit $planLimit): bool
    {
        return $user->is_platform_admin;
    }

    public function delete(User $user, PlanLimit $planLimit): bool
    {
        return $user->is_platform_admin;
    }
}