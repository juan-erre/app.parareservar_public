<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\EntityUser;
use App\Models\User;
use App\Tenancy\TenantContext;
use App\Services\EntityMemberService;

class EntityUserPolicy
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly EntityMemberService $entityMemberService,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::UsersView->value);
    }

    public function view(
        User $user,
        EntityUser $membership,
    ): bool {
        return $membership->entity_id === $this->tenantContext->id()
            && $user->can(PermissionName::UsersView->value);
    }

    public function create(User $user): bool
    {
        return $this->tenantContext->has()
            && $user->is_platform_admin;
    }

    public function update(
        User $user,
        EntityUser $membership,
    ): bool {

        if ($membership->user?->is_platform_admin === true) {
            return false;
        }

        if (
            $membership->entity_id !== $this->tenantContext->id()
            || ! $user->can(PermissionName::UsersManage->value)
        ) {
            return false;
        }

        // El administrador no puede gestionar a otro administrador.
        if (
            ! $user->is_platform_admin
            && $this->hasEntityRole($user, $membership->entity_id, RoleName::Admin)
            && $this->entityMemberService->userHasRole(
                $membership->user,
                $membership->entity_id,
                RoleName::Admin,
            )
        ) {
            return false;
        }

        return true;
    }

    private function hasEntityRole(
        User $user,
        int|string $entityId,
        RoleName $role,
    ): bool {
        $registrar = app(\Spatie\Permission\PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($entityId);
            $user->unsetRelation('roles');

            return $user->hasRole($role->value);
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $user->unsetRelation('roles');
            $registrar->forgetCachedPermissions();
        }
    }

    public function delete(User $user, EntityUser $membership): bool
    {
        if ($membership->user?->is_platform_admin === true) {
            return false;
        }

        if (
            ! $this->tenantContext->has()
            || (int) $membership->entity_id !== (int) $this->tenantContext->id()
        ) {
            return false;
        }

        if (! $user->is_platform_admin
            && ! $user->can(PermissionName::UsersManage->value)) {
            return false;
        }

        if ($this->entityMemberService->userHasRole(
            $membership->user,
            $membership->entity_id,
            RoleName::Owner,
        )) {
            return false;
        }

        $targetIsAdmin = $this->entityMemberService->userHasRole(
            $membership->user,
            $membership->entity_id,
            RoleName::Admin,
        );

        if (! $targetIsAdmin || $user->is_platform_admin) {
            return true;
        }

        return $this->entityMemberService->userHasRole(
            $user,
            $membership->entity_id,
            RoleName::Owner,
        );
    }
}
