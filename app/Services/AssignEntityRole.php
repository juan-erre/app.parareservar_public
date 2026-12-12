<?php

namespace App\Services;

use App\Models\Entity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// Limita a que un usuario solo pueda tener un rol dentro de una entidad
class AssignEntityRole
{
    public function __construct(
        private readonly PermissionRegistrar $permissionRegistrar,
    ) {}

    public function handle(
        User $user,
        Entity $entity,
        Role $role,
    ): void {
        if (
            (int) $role->team_id !== (int) $entity->getKey()
            || $role->guard_name !== 'web'
        ) {
            throw new InvalidArgumentException(
                'The role must belong to the selected entity and use the web guard.',
            );
        }

        DB::transaction(function () use ($user, $entity, $role): void {
            // Serializa los cambios de rol para este usuario.
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $previousTeamId = $this->permissionRegistrar
                ->getPermissionsTeamId();

            try {
                $this->permissionRegistrar->setPermissionsTeamId(
                    $entity->getKey(),
                );

                $lockedUser->unsetRelation('roles');
                $lockedUser->unsetRelation('permissions');

                // Reemplaza los roles del usuario en la entidad actual.
                $lockedUser->syncRoles([$role]);

                $lockedUser->unsetRelation('roles');
                $lockedUser->unsetRelation('permissions');
            } finally {
                $this->permissionRegistrar->setPermissionsTeamId(
                    $previousTeamId,
                );

                $this->permissionRegistrar->forgetCachedPermissions();
            }
        });
    }

}