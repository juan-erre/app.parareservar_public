<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class DeleteUserAccountService
{
    public function execute(User $user): void
    {
        DB::transaction(function () use ($user): void {
            // Bloquear el registro para evitar operaciones concurrentes.
            $user = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->is_platform_admin === true) {
                throw new \Illuminate\Auth\Access\AuthorizationException(
                    'No se puede eliminar una cuenta de administrador de plataforma.',
                );
            }

            // Revocar todos los tokens de Sanctum.
            $user->tokens()->delete();

            $modelId = $user->getKey();
            $modelType = $user->getMorphClass();

            // Eliminar roles en todos los equipos de Spatie.
            DB::table(
                config('permission.table_names.model_has_roles')
            )
                ->where(
                    config('permission.column_names.model_morph_key') ?: 'model_id',
                    $modelId,
                )
                ->where('model_type', $modelType)
                ->delete();

            // Eliminar permisos directos en todos los equipos.
            DB::table(
                config('permission.table_names.model_has_permissions')
            )
                ->where(
                    config('permission.column_names.model_morph_key') ?: 'model_id',
                    $modelId,
                )
                ->where('model_type', $modelType)
                ->delete();

            // Eliminar las membresías de todas las entidades.
            DB::table('entity_user')
                ->where('user_id', $modelId)
                ->delete();

            // Revocar invitaciones pendientes dirigidas a este correo.
            // No se eliminan las invitaciones históricas ya aceptadas.
            DB::table('entity_invitations')
                ->where('email', mb_strtolower(trim($user->email)))
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            // Conservar el registro histórico mediante SoftDeletes.
            $user->delete();
        });

        // Invalidar la caché de permisos una vez confirmada la transacción.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
