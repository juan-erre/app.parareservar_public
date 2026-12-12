<?php

namespace App\Policies;

use App\Models\Entity;
use App\Models\TicketValidationDevice;
use App\Models\User;

class TicketValidationDevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ticket_validation_devices.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('ticket_validation_devices.manage');
    }

    public function view(
        User $user,
        TicketValidationDevice $device,
        Entity $entity,
    ): bool {
        return $device->entity_id === $entity->id
            && $user->can('ticket_validation_devices.manage');
    }

    public function update(
        User $user,
        TicketValidationDevice $device,
        Entity $entity,
    ): bool {
        return $device->entity_id === $entity->id
            && $user->can('ticket_validation_devices.manage');
    }

    public function delete(
        User $user,
        TicketValidationDevice $device,
        Entity $entity,
    ): bool {
        return $device->entity_id === $entity->id
            && $user->can('ticket_validation_devices.manage');
    }
}