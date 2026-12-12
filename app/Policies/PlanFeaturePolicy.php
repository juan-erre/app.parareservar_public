<?php

namespace App\Policies;

use App\Models\PlanFeature;
use App\Models\User;

class PlanFeaturePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function view(User $user, PlanFeature $planFeature): bool
    {
        return $user->is_platform_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function update(User $user, PlanFeature $planFeature): bool
    {
        return $user->is_platform_admin;
    }

    public function delete(User $user, PlanFeature $planFeature): bool
    {
        return $user->is_platform_admin;
    }
}