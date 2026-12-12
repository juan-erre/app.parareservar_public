<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\EntityInvitation;
use App\Models\User;
use App\Services\EntityMemberService;
use App\Tenancy\TenantContext;

class EntityInvitationPolicy
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly EntityMemberService $members,
    ) {
    }

    public function viewAny(User $user): bool
    {
        if (
            $user->is_platform_admin
            || ! $this->tenantContext->has()
        ) {
            return false;
        }

        $entityId = $this->tenantContext->id();

        return $this->isOwner($user, $entityId)
            || (
                $this->isAdmin($user, $entityId)
                && $user->can(PermissionName::UsersManage->value)
            );
    }

    public function view(User $user, EntityInvitation $invitation): bool
    {
        return $this->belongsToCurrentEntity($invitation)
            && $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        if (
            $user->is_platform_admin
            || ! $this->tenantContext->has()
        ) {
            return false;
        }

        $entityId = $this->tenantContext->id();

        return $this->isOwner($user, $entityId)
            || (
                $this->isAdmin($user, $entityId)
                && $user->can(PermissionName::UsersManage->value)
            );
    }

    public function delete(User $user, EntityInvitation $invitation): bool
    {
        if (
            ! $this->belongsToCurrentEntity($invitation)
            || $invitation->accepted_at !== null
        ) {
            return false;
        }

        if (! $this->viewAny($user)) {
            return false;
        }

        // Solo el propietario puede gestionar invitaciones para el rol admin.
        if ($invitation->role === RoleName::Admin) {
            return $this->isOwner($user, $invitation->entity_id);
        }

        return true;
    }

    private function belongsToCurrentEntity(
        EntityInvitation $invitation,
    ): bool {
        return $this->tenantContext->has()
            && (int) $this->tenantContext->id()
                === (int) $invitation->entity_id;
    }

    private function isOwner(User $user, int|string $entityId): bool
    {
        return $this->members->userHasRole(
            $user,
            $entityId,
            RoleName::Owner,
        );
    }

    private function isAdmin(User $user, int|string $entityId): bool
    {
        return $this->members->userHasRole(
            $user,
            $entityId,
            RoleName::Admin,
        );
    }
}
