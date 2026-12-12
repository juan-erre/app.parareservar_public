<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\EntitySetting;
use App\Models\User;
use App\Tenancy\TenantContext;

class EntitySettingPolicy
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->tenantContext->has()
            && $user->can(PermissionName::SettingsView->value);
    }

    public function view(
        User $user,
        EntitySetting $setting,
    ): bool {
        return $this->tenantContext->has()
            && (int) $setting->entity_id === $this->tenantContext->id()
            && $user->can(PermissionName::SettingsView->value);
    }

    public function create(User $user): bool
    {
        return $this->tenantContext->has()
            && $user->can(PermissionName::SettingsUpdate->value);
    }

    public function update(
        User $user,
        EntitySetting $setting,
    ): bool {
        return $this->tenantContext->has()
            && (int) $setting->entity_id === $this->tenantContext->id()
            && $user->can(PermissionName::SettingsUpdate->value);
    }
}
