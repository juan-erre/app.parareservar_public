<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrRestoreUserService
{
    /**
     * Crea una cuenta nueva o recupera una cuenta eliminada.
     *
     * @return array{user: User, restored: bool}
     */
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $email = mb_strtolower(trim($data['email']));

            $existingUser = User::withTrashed()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($existingUser && ! $existingUser->trashed()) {
                throw ValidationException::withMessages([
                    'email' => 'Ya existe una cuenta con este correo electrónico.',
                ]);
            }

            if ($existingUser) {
                return [
                    'user' => app(RestoreDeletedUserService::class)->restore(
                        $existingUser->id,
                        $data,
                    ),
                    'restored' => true,
                ];
            }

            $data['is_platform_admin'] = false;

            // Asignar fotografía predeterminada si no se ha seleccionado ninguna.
            if (blank($data['photo'] ?? null)) {
                $data['photo'] = 'imagenes/perfiles/perfil_default.webp';
            }

            $user = new User();
            $user->forceFill($data);
            $user->save();

            return [
                'user' => $user,
                'restored' => false,
            ];
        });
    }
}
