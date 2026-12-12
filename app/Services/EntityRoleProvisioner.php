<?php

namespace App\Services;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Entity;
use App\Support\EntityRolePermissions;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class EntityRoleProvisioner
{
    public function ensure(
        Entity $entity,
        RoleName $roleName,
    ): Role {
        if ($roleName === RoleName::Owner) {
            throw new InvalidArgumentException(
                'El rol owner debe gestionarse mediante el flujo de creación de entidades.',
            );
        }

        if (! in_array($roleName, [
            RoleName::Admin,
            RoleName::Manager,
            RoleName::Staff,
        ], true)) {
            throw new InvalidArgumentException(
                'El rol solicitado no está permitido para una membresía ordinaria.',
            );
        }

        $permissionNames = EntityRolePermissions::forRole($roleName);

        $validPermissionNames = array_map(
            static fn (PermissionName $permission): string => $permission->value,
            PermissionName::cases(),
        );

        $unknownNames = array_diff(
            $permissionNames,
            $validPermissionNames,
        );

        if ($unknownNames !== []) {
            throw new LogicException(
                'Permisos no definidos en PermissionName: '
                . implode(', ', $unknownNames),
            );
        }

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($entity->getKey());
            $registrar->forgetCachedPermissions();

            return DB::transaction(function () use (
                $entity,
                $roleName,
                $permissionNames,
                $registrar,
            ): Role {
                $role = Role::query()->firstOrCreate([
                    'name' => $roleName->value,
                    'guard_name' => 'web',
                    'team_id' => $entity->getKey(),
                ]);

                $permissions = collect($permissionNames)
                    ->unique()
                    ->map(
                        static fn (string $name): Permission => Permission::query()
                            ->firstOrCreate([
                                'name' => $name,
                                'guard_name' => 'web',
                            ]),
                    );

                $role->syncPermissions($permissions);

                $registrar->forgetCachedPermissions();

                return $role;
            });
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $registrar->forgetCachedPermissions();
        }
    }
}
