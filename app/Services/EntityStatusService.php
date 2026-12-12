<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\EntityStatus;
use App\Enums\RoleName;
use App\Enums\SubscriptionStatus;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EntityStatusService
{
    public function applyRequestedStatus(
        Entity $entity,
        EntityStatus $requestedStatus,
    ): Entity {
        if ($requestedStatus === EntityStatus::Blocked) {
            $entity->status = EntityStatus::Blocked;
            $entity->save();

            return $entity;
        }

        $entity->status = EntityStatus::Inactive;
        $entity->save();

        return $this->synchronize($entity);
    }

    public function synchronize(Entity $entity): Entity
    {
        if ($entity->status === EntityStatus::Blocked) {
            return $entity;
        }

        $subscription = app(EntityPlanService::class)
            ->latestSubscription($entity);

        if (! $subscription) {
            $entity->status = EntityStatus::Inactive;
            $entity->save();

            return $entity;
        }

        $subscription->loadMissing('plan');

        $plan = $subscription->plan;

        if (! $plan) {
            $entity->status = EntityStatus::Inactive;
            $entity->save();

            return $entity;
        }

        $isFreePlan = (float) $plan->price_monthly === 0.0
            && (float) $plan->price_yearly === 0.0;

        $subscriptionStatus = $subscription->status
            instanceof SubscriptionStatus
                ? $subscription->status
                : SubscriptionStatus::tryFrom(
                    (string) $subscription->status,
                );

        if ($isFreePlan) {
            if ($subscriptionStatus !== SubscriptionStatus::Active) {
                $subscription->update([
                    'status' => SubscriptionStatus::Active,
                    'ends_at' => null,
                    'cancelled_at' => null,
                ]);
            }

            $subscriptionStatus = SubscriptionStatus::Active;
        }

        $subscriptionAllowsActiveEntity = in_array(
            $subscriptionStatus,
            [
                SubscriptionStatus::Trialing,
                SubscriptionStatus::Active,
                SubscriptionStatus::PastDue,
            ],
            true,
        );

        $entity->status = $subscriptionAllowsActiveEntity
            && $this->hasValidOwner($entity)
                ? EntityStatus::Active
                : EntityStatus::Inactive;

        $entity->save();

        return $entity;
    }

    public function hasValidOwner(Entity $entity): bool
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

        return DB::table('entity_user')
            ->join('users', 'users.id', '=', 'entity_user.user_id')
            ->join(
                $modelHasRolesTable,
                "{$modelHasRolesTable}.{$modelMorphKey}",
                '=',
                'users.id',
            )
            ->join(
                $rolesTable,
                "{$rolesTable}.id",
                '=',
                "{$modelHasRolesTable}.{$rolePivotKey}",
            )
            ->where('entity_user.entity_id', $entity->id)
            ->where('entity_user.status', ActiveStatus::Active->value)
            ->where('users.is_platform_admin', false)
            ->whereNull('users.deleted_at')
            ->where("{$modelHasRolesTable}.model_type", User::class)
            ->where("{$rolesTable}.name", RoleName::Owner->value)
            ->where("{$rolesTable}.guard_name", 'web')
            ->where("{$rolesTable}.{$teamForeignKey}", $entity->id)
            ->whereColumn(
                "{$modelHasRolesTable}.{$teamForeignKey}",
                "{$rolesTable}.{$teamForeignKey}",
            )
            ->exists();
    }
}
