<?php

namespace App\Policies;

use App\Models\PlanCommissionTier;
use App\Models\User;

class PlanCommissionTierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function view(
        User $user,
        PlanCommissionTier $planCommissionTier,
    ): bool {
        return $user->is_platform_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function update(
        User $user,
        PlanCommissionTier $planCommissionTier,
    ): bool {
        return $user->is_platform_admin;
    }

    public function delete(
        User $user,
        PlanCommissionTier $planCommissionTier,
    ): bool {
        return $user->is_platform_admin;
    }
}