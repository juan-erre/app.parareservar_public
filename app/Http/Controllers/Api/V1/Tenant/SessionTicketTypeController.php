<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreSessionTicketTypeRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateSessionTicketTypeRequest;
use App\Http\Resources\Api\V1\Tenant\SessionTicketTypeResource;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\Entity;
use App\Models\SessionTicketType;
use App\Services\SessionTicketTypeService;
use Illuminate\Http\Request;

class SessionTicketTypeController extends Controller
{
    public function __construct(
        private readonly SessionTicketTypeService $service,
    ) {
    }

    public function index(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        Request $request,
    ) {
        $this->validateRouteHierarchy($entity, $activity, $session);

        $this->authorize('viewAny', SessionTicketType::class);

        $validated = $request->validate([
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);

        $sessionTicketTypes = $session->sessionTicketTypes()
            ->with('ticketType')
            ->orderBy('id')
            ->paginate($perPage);

        return SessionTicketTypeResource::collection(
            $sessionTicketTypes,
        );
    }

    public function store(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        StoreSessionTicketTypeRequest $request,
    ) {
        $this->validateRouteHierarchy($entity, $activity, $session);

        $this->authorize('create', SessionTicketType::class);

        $sessionTicketType = $this->service->create(
            $activity,
            $session,
            $request->validated(),
        );

        return (new SessionTicketTypeResource($sessionTicketType))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        SessionTicketType $sessionTicketType,
    ): SessionTicketTypeResource {
        $this->validateRouteHierarchy(
            $entity,
            $activity,
            $session,
            $sessionTicketType,
        );

        $this->authorize('view', $sessionTicketType);

        return new SessionTicketTypeResource(
            $sessionTicketType->load('ticketType'),
        );
    }

    public function update(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        UpdateSessionTicketTypeRequest $request,
        SessionTicketType $sessionTicketType,
    ): SessionTicketTypeResource {
        $this->validateRouteHierarchy(
            $entity,
            $activity,
            $session,
            $sessionTicketType,
        );

        $this->authorize('update', $sessionTicketType);

        return new SessionTicketTypeResource(
            $this->service->update(
                $sessionTicketType,
                $request->validated(),
            ),
        );
    }

    public function destroy(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        SessionTicketType $sessionTicketType,
    ) {
        $this->validateRouteHierarchy(
            $entity,
            $activity,
            $session,
            $sessionTicketType,
        );

        $this->authorize('delete', $sessionTicketType);

        $this->service->delete($sessionTicketType);

        return response()->noContent();
    }

    private function validateRouteHierarchy(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        ?SessionTicketType $sessionTicketType = null,
    ): void {
        abort_unless(
            (int) $activity->entity_id === (int) $entity->id,
            404,
        );

        abort_unless(
            (int) $session->activity_id === (int) $activity->id,
            404,
        );

        if ($sessionTicketType !== null) {
            abort_unless(
                (int) $sessionTicketType->activity_session_id
                    === (int) $session->id,
                404,
            );
        }
    }
}
