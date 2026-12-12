<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreTicketValidationRequest;
use App\Http\Resources\Api\V1\Tenant\TicketValidationResource;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\Entity;
use App\Models\TicketValidationDevice;
use App\Services\TicketValidationService;

class TicketValidationController extends Controller
{
   
    public function store(
        StoreTicketValidationRequest $request,
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        TicketValidationService $ticketValidationService,
    ): TicketValidationResource {
        if ($session->activity_id !== $activity->id) {
            abort(404);
        }

        $validationDevice = TicketValidationDevice::query()
            ->where('entity_id', $entity->id)
            ->whereKey($request->integer('validation_device_id'))
            ->firstOrFail();

        abort_unless(
            $validationDevice->user_id === null
                || (int) $validationDevice->user_id === (int) $request->user()->id,
            403,
            'Este dispositivo está asignado a otro usuario.',
        );

        $validation = $ticketValidationService->validate(
            entity: $entity,
            validationToken: $request->string('validation_token')->toString(),
            validationDevice: $validationDevice,
            validatedBy: $request->user(),
            deviceInfo: $request->input('device_info'),
            ipAddress: $request->ip(),
            metadata: $request->input('metadata'),
            expectedSession: $session,
        );

        $validation->load([
            'ticket',
        ]);

        return new TicketValidationResource($validation);
    }

}

/// Aquí ocurre algo importante: ->where('entity_id', $entity->id) , así, aunque alguien conozca el ID de un dispositivo perteneciente a otra entidad, el endpoint no lo utilizará.