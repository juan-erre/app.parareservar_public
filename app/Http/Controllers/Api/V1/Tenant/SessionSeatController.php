<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreSessionSeatRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateSessionSeatRequest;
use App\Http\Resources\Api\V1\Tenant\SessionSeatResource;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\Entity;
use App\Models\SessionSeat;
use App\Services\SessionSeatService;
use Illuminate\Http\Request;

class SessionSeatController extends Controller
{
    public function __construct(
        private readonly SessionSeatService $service,
    ) {
    }

    public function index(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        Request $request,
    ) {
        $this->authorize(
            'viewAny',
            SessionSeat::class,
        );

        $perPage = min(
            max($request->integer('per_page', 15), 1),
            100,
        );

        $sessionSeats = SessionSeat::query()
            ->where(
                'activity_session_id',
                $session->id,
            )
            ->with([
                'seat',
                'sessionTicketType',
            ])
            ->orderBy('id')
            ->paginate($perPage);

        return SessionSeatResource::collection(
            $sessionSeats,
        );
    }

    public function store(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        StoreSessionSeatRequest $request,
    ) {
        $this->authorize(
            'create',
            SessionSeat::class,
        );

        $sessionSeat = $this->service->create(
            $session,
            $request->validated(),
        );

        return (new SessionSeatResource($sessionSeat))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        SessionSeat $sessionSeat,
    ): SessionSeatResource {
        $this->authorize(
            'view',
            $sessionSeat,
        );

        return new SessionSeatResource(
            $sessionSeat->load([
                'seat',
                'sessionTicketType',
            ]),
        );
    }

    public function update(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        UpdateSessionSeatRequest $request,
        SessionSeat $sessionSeat,
    ): SessionSeatResource {
        $this->authorize(
            'update',
            $sessionSeat,
        );

        return new SessionSeatResource(
            $this->service->update(
                $sessionSeat,
                $request->validated(),
            ),
        );
    }

    public function destroy(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        SessionSeat $sessionSeat,
    ) {
        $this->authorize(
            'delete',
            $sessionSeat,
        );

        $this->service->delete($sessionSeat);

        return response()->noContent();
    }
}