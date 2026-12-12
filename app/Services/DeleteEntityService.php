<?php

namespace App\Services;

use App\Enums\EntityStatus;
use App\Enums\RoleName;
use App\Enums\SubscriptionStatus;
use App\Models\Entity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class DeleteEntityService
{
    public function execute(Entity $entity): void
    {
        DB::transaction(function () use ($entity): void {
            $entity = Entity::query()
                ->whereKey($entity->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($entity->status !== EntityStatus::Blocked) {
                throw ValidationException::withMessages([
                    'entity' => 'Solo se pueden eliminar entidades bloqueadas.',
                ]);
            }

            Gate::authorize('delete', $entity);

            $teamForeignKey = config('permission.column_names.team_foreign_key')
                ?: 'team_id';

            $rolePivotKey = config('permission.column_names.role_pivot_key')
                ?: 'role_id';

            $modelHasRolesTable = config('permission.table_names.model_has_roles')
                ?: 'model_has_roles';

            $rolesTable = config('permission.table_names.roles')
                ?: 'roles';

            $ownerRoleIds = DB::table($rolesTable)
                ->where('name', RoleName::Owner->value)
                ->where('guard_name', 'web')
                ->where($teamForeignKey, $entity->id)
                ->pluck('id');

            if ($ownerRoleIds->isNotEmpty()) {
                DB::table($modelHasRolesTable)
                    ->whereIn($rolePivotKey, $ownerRoleIds)
                    ->where($teamForeignKey, $entity->id)
                    ->where('model_type', \App\Models\User::class)
                    ->delete();
            }

            $entity->subscriptions()
                ->whereIn('status', [
                    SubscriptionStatus::Trialing->value,
                    SubscriptionStatus::Active->value,
                    SubscriptionStatus::PastDue->value,
                    SubscriptionStatus::Paused->value,
                ])
                ->update([
                    'status' => SubscriptionStatus::Cancelled->value,
                    'ends_at' => now(),
                    'cancelled_at' => now(),
                ]);

            $entity->users()->detach();

            $entity->delete();

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });
    }
}
