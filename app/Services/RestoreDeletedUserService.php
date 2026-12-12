<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RestoreDeletedUserService
{
    /**
     * Recupera una cuenta eliminada conservando su ID.
     *
     * No restaura membresías, roles, permisos ni invitaciones.
     */
    public function restore(int $userId, array $data): User
    {
        return DB::transaction(function () use ($userId, $data): User {
            $user = User::withTrashed()
                ->whereKey($userId)
                ->lockForUpdate()
                ->first();

            if (! $user || ! $user->trashed()) {
                throw ValidationException::withMessages([
                    'email' => 'No se puede recuperar esta cuenta.',
                ]);
            }

            if ($user->is_platform_admin === true) {
                throw ValidationException::withMessages([
                    'email' => 'No se puede recuperar una cuenta de administrador de plataforma.',
                ]);
            }

            $previousStatus = $user->status;

            $user->forceFill([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => mb_strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'phone' => $data['phone'] ?? null,
                'photo' => $data['photo'] ?? null,
                'locale' => $data['locale'] ?? $user->locale,
                'status' => $previousStatus === UserStatus::Blocked
                    ? UserStatus::Blocked
                    : UserStatus::Inactive,
                'email_verified_at' => null,
                'login_verification_at' => null,
                'last_login_at' => null,
                'remember_token' => null,
            ]);

            $user->restore();
            $user->save();

            return $user->refresh();
        });
    }
}
