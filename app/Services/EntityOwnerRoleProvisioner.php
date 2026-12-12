<?php

namespace App\Services;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Entity;
use App\Support\EntityRolePermissions;
use Illuminate\Support\Facades\DB;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class EntityOwnerRoleProvisioner
{
    public function __construct(
        private readonly PermissionRegistrar $registrar,
    ) {}

    public function ensure(Entity $entity): Role
    {
        $registrar = $this->registrar;
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($entity->getKey());
            $registrar->forgetCachedPermissions();

            return DB::transaction(function () use (
                $entity,
                $registrar,
            ): Role {
                $permissionNames = EntityRolePermissions::forRole(
                    RoleName::Owner,
                );

                $validPermissionNames = array_map(
                    static fn (PermissionName $permission): string =>
                        $permission->value,
                    PermissionName::cases(),
                );

                $unknownNames = array_diff(
                    $permissionNames,
                    $validPermissionNames,
                );

                if ($unknownNames !== []) {
                    throw new LogicException(
                        'Permisos de owner no definidos en PermissionName: '
                        . implode(', ', $unknownNames),
                    );
                }

                $permissions = collect($permissionNames)
                    ->unique()
                    ->map(
                        static fn (string $name): Permission =>
                            Permission::query()->firstOrCreate([
                                'name' => $name,
                                'guard_name' => 'web',
                            ]),
                    );

                $role = Role::query()->firstOrCreate([
                    'name' => RoleName::Owner->value,
                    'guard_name' => 'web',
                    'team_id' => $entity->getKey(),
                ]);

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