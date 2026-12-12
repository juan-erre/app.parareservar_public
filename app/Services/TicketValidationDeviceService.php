<?php

namespace App\Services;

use App\Enums\ValidationDeviceStatus;
use App\Models\Entity;
use App\Models\TicketValidationDevice;
use Illuminate\Support\Facades\DB;

class TicketValidationDeviceService
{
    public function create(
        Entity $entity,
        array $data,
    ): TicketValidationDevice {
        return DB::transaction(function () use ($entity, $data) {
            return $entity->ticketValidationDevices()->create([
                'name' => $data['name'],
                'identifier' => $data['identifier'] ?? null,
                'user_id' => $data['user_id'] ?? null,
                'status' => $data['status'] ?? ValidationDeviceStatus::Active,
                'last_used_at' => null,
                'metadata' => $data['metadata'] ?? null,
            ]);
        });
    }

    public function update(
        Entity $entity,
        TicketValidationDevice $device,
        array $data,
    ): TicketValidationDevice {
        if ($device->entity_id !== $entity->id) {
            abort(404);
        }

        return DB::transaction(function () use ($device, $data) {
            $device = TicketValidationDevice::query()
                ->whereKey($device->id)
                ->lockForUpdate()
                ->firstOrFail();

            $device->fill($data);
            $device->save();

            return $device->fresh();
        });
    }

    public function delete(
        Entity $entity,
        TicketValidationDevice $device,
    ): void {
        if ($device->entity_id !== $entity->id) {
            abort(404);
        }

        $device->delete();
    }
}