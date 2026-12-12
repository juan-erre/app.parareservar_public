<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use App\Services\AccessibleEntityService;
use Spatie\Permission\PermissionRegistrar;

class RefundPolicy
{
    public function create(User $user, Order $order): bool
    {
        return $this->authorizeEntityPermission(
            $user,
            $order,
            'orders.refund',
        );
    }

    public function view(User $user, Refund $refund): bool
    {
        return $this->authorizeEntityPermission(
            $user,
            $refund->order,
            'orders.view',
        );
    }

    public function cancel(User $user, Refund $refund): bool
    {
        return $this->authorizeEntityPermission(
            $user,
            $refund->order,
            'orders.refund',
        );
    }

    private function authorizeEntityPermission(
        User $user,
        Order $order,
        string $permission,
    ): bool {
        if ($user->is_platform_admin) {
            return true;
        }

        $entityId = (int) $order->entity_id;

        $hasMembership = app(AccessibleEntityService::class)
            ->queryFor($user)
            ->whereKey($entityId)
            ->exists();

        if (! $hasMembership) {
            return false;
        }

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($entityId);

            $user->unsetRelation('roles');
            $user->unsetRelation('permissions');

            return $user->can($permission);
        } finally {
            $user->unsetRelation('roles');
            $user->unsetRelation('permissions');

            $registrar->setPermissionsTeamId($previousTeamId);
        }
    }
}
