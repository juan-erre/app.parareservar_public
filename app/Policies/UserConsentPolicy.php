<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserConsent;

class UserConsentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(
        User $user,
        UserConsent $consent,
    ): bool {
        return $consent->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function revoke(
        User $user,
        UserConsent $consent,
    ): bool {
        return $consent->user_id === $user->id;
    }
}