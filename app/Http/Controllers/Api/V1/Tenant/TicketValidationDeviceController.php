<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreTicketValidationDeviceRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateTicketValidationDeviceRequest;
use App\Http\Resources\Api\V1\Tenant\TicketValidationDeviceResource;
use App\Models\Entity;
use App\Models\TicketValidationDevice;
use App\Services\TicketValidationDeviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TicketValidationDeviceController extends Controller
{
    public function index(
        Entity $entity,
    ): AnonymousResourceCollection {
        $this->authorize(
            'viewAny',
            TicketValidationDevice::class,
        );

        $devices = $entity->ticketValidationDevices()
            ->orderBy('name')
            ->paginate();

        return TicketValidationDeviceResource::collection($devices);
    }

    public function store(
        StoreTicketValidationDeviceRequest $request,
        Entity $entity,
        TicketValidationDeviceService $service,
    ): TicketValidationDeviceResource {
        $this->authorize(
            'create',
            TicketValidationDevice::class,
        );

        $device = $service->create(
            $entity,
            $request->validated(),
        );

        return new TicketValidationDeviceResource($device);
    }

    public function show(
        Entity $entity,
        TicketValidationDevice $ticketValidationDevice,
    ): TicketValidationDeviceResource {
        $this->authorize(
            'view',
            [
                $ticketValidationDevice,
                $entity,
            ],
        );

        return new TicketValidationDeviceResource(
            $ticketValidationDevice,
        );
    }

    public function update(
        UpdateTicketValidationDeviceRequest $request,
        Entity $entity,
        TicketValidationDevice $ticketValidationDevice,
        TicketValidationDeviceService $service,
    ): TicketValidationDeviceResource {
        $this->authorize(
            'update',
            [
                $ticketValidationDevice,
                $entity,
            ],
        );

        $device = $service->update(
            $entity,
            $ticketValidationDevice,
            $request->validated(),
        );

        return new TicketValidationDeviceResource($device);
    }

    public function destroy(
        Entity $entity,
        TicketValidationDevice $ticketValidationDevice,
        TicketValidationDeviceService $service,
    ): JsonResponse {
        $this->authorize(
            'delete',
            [
                $ticketValidationDevice,
                $entity,
            ],
        );

        $service->delete(
            $entity,
            $ticketValidationDevice,
        );

        return response()->json(null, 204);
    }
}