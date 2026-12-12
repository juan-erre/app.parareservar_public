<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin === true;
    }

    public function view(User $user, User $target): bool
    {
        return $user->is_platform_admin === true;
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin === true;
    }

    public function update(User $user, User $target): bool
    {
        return $user->is_platform_admin === true
            && $target->is_platform_admin !== true;
    }

    public function delete(User $user, User $target): bool
    {
        if (
            $user->is_platform_admin !== true
            || $target->is_platform_admin === true
        ) {
            return false;
        }

        return ! $this->isOwnerOfAnyEntity($target);
    }

    public function isOwner(User $user, User $target): bool
    {
        return $this->isOwnerOfAnyEntity($target);
    }

    private function isOwnerOfAnyEntity(User $user): bool
    {
        $teamForeignKey = config('permission.column_names.team_foreign_key')
            ?: 'team_id';

        $rolePivotKey = config('permission.column_names.role_pivot_key')
            ?: 'role_id';

        $modelMorphKey = config('permission.column_names.model_morph_key')
            ?: 'model_id';

        $modelHasRolesTable = config('permission.table_names.model_has_roles')
            ?: 'model_has_roles';

        $rolesTable = config('permission.table_names.roles')
            ?: 'roles';

        return DB::table($modelHasRolesTable)
            ->join(
                $rolesTable,
                "{$rolesTable}.id",
                '=',
                "{$modelHasRolesTable}.{$rolePivotKey}",
            )
            ->where(
                "{$modelHasRolesTable}.{$modelMorphKey}",
                $user->getKey(),
            )
            ->where(
                "{$modelHasRolesTable}.model_type",
                $user->getMorphClass(),
            )
            ->where(
                "{$rolesTable}.name",
                RoleName::Owner->value,
            )
            ->where("{$rolesTable}.guard_name", 'web')
            ->whereColumn(
                "{$modelHasRolesTable}.{$teamForeignKey}",
                "{$rolesTable}.{$teamForeignKey}",
            )
            ->exists();
    }
}
