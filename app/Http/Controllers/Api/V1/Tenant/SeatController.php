<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreSeatRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateSeatRequest;
use App\Http\Resources\Api\V1\Tenant\SeatResource;
use App\Models\Entity;
use App\Models\Seat;
use App\Models\Venue;
use App\Models\VenueSection;
use App\Services\SeatService;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SeatController extends Controller
{
    public function __construct(
        private readonly SeatService $service,
    ) {
    }

    public function index(
        Entity $entity,
        Venue $venue,
        VenueSection $section,
    ): AnonymousResourceCollection {
        $this->authorize(
            'viewAny',
            [Seat::class, $entity, $venue, $section],
        );

        return SeatResource::collection(
            $this->service->paginate($section),
        );
    }

    public function store(
        Entity $entity,
        Venue $venue,
        VenueSection $section,
        StoreSeatRequest $request,
    ): SeatResource {
        $this->authorize(
            'create',
            [Seat::class, $entity, $venue, $section],
        );

        return new SeatResource(
            $this->service->create(
                $section,
                $request->validated(),
            ),
        );
    }

    public function show(
        Entity $entity,
        Venue $venue,
        VenueSection $section,
        Seat $seat,
    ): SeatResource {
        $this->authorize(
            'view',
            [$seat, $entity, $venue, $section],
        );

        return new SeatResource($seat);
    }

    public function update(
        Entity $entity,
        Venue $venue,
        VenueSection $section,
        Seat $seat,
        UpdateSeatRequest $request,
    ): SeatResource {
        $this->authorize(
            'update',
            [$seat, $entity, $venue, $section],
        );

        return new SeatResource(
            $this->service->update(
                $seat,
                $request->validated(),
            ),
        );
    }

    public function destroy(
        Entity $entity,
        Venue $venue,
        VenueSection $section,
        Seat $seat,
    ): Response {
        $this->authorize(
            'delete',
            [$seat, $entity, $venue, $section],
        );

        $this->service->delete($seat);

        return response()->noContent();
    }
}