<?php

namespace App\Support;

use App\Models\User;

/**
 * Identifica la cuenta compartida de demostración.
 */
final class DemoAccount
{
    public const EMAIL = 'demo_owner_1@email.com';

    public const ADMIN_EMAIL = 'platform_admin_1@parareservar.com';

    public static function matches(User $user): bool
    {
        return mb_strtolower(trim((string) $user->email))
            === self::EMAIL;
    }
}
