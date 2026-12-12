<?php

namespace App\Policies;

use App\Models\Entity;
use App\Models\User;
use App\Enums\EntityStatus;

class EntityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function view(User $user, Entity $entity): bool
    {
        return $user->is_platform_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function update(User $user, Entity $entity): bool
    {
        return $user->is_platform_admin;
    }

    public function delete(User $user, Entity $entity): bool
    {
        return $user->is_platform_admin
            && $entity->status === EntityStatus::Blocked;
    }
}