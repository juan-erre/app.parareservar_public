<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\ActivityCategory;
use App\Models\User;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;

class ActivityCategoryPolicy
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    private function isPlatformAdminPanel(User $user): bool
    {
        return $user->is_platform_admin
            && Filament::getCurrentPanel()?->getId() === 'platform';
    }

    public function viewAny(User $user): bool
    {
        if ($this->isPlatformAdminPanel($user)) {
            return true;
        }

        return $user->can(
            PermissionName::ActivitiesView->value,
        );
    }

    public function view(
        User $user,
        ActivityCategory $category,
    ): bool {
        if ($this->isPlatformAdminPanel($user)) {
            return $category->entity_id === null
                && $category->parent_id === null;
        }

        return $category->entity_id === $this->tenantContext->id()
            && $user->can(
                PermissionName::ActivitiesView->value,
            );
    }

    public function create(User $user): bool
    {
        if ($this->isPlatformAdminPanel($user)) {
            return true;
        }

        return $user->can(
            PermissionName::ActivitiesCreate->value,
        );
    }

    public function update(
        User $user,
        ActivityCategory $category,
    ): bool {
        if ($this->isPlatformAdminPanel($user)) {
            return $category->entity_id === null
                && $category->parent_id === null;
        }

        return $category->entity_id === $this->tenantContext->id()
            && $user->can(
                PermissionName::ActivitiesUpdate->value,
            );
    }

    public function delete(
        User $user,
        ActivityCategory $category,
    ): bool {
        if ($this->isPlatformAdminPanel($user)) {
            return $category->entity_id === null
                && $category->parent_id === null
                && ! $category->children()->exists()
                && ! $category->activities()->exists();
        }

        return $category->entity_id === $this->tenantContext->id()
            && $user->can(
                PermissionName::ActivitiesDelete->value,
            );
    }
}
