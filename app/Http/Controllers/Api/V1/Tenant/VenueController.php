<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreVenueRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateVenueRequest;
use App\Http\Resources\Api\V1\Tenant\VenueResource;
use App\Models\Entity;
use App\Models\Venue;
use App\Services\VenueService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VenueController extends Controller
{
    public function __construct(
        private readonly VenueService $service,
    ) {
    }

    public function index(
        Entity $entity,
        Request $request,
    ): AnonymousResourceCollection {
        $this->authorize('viewAny', [Venue::class, $entity]);

        return VenueResource::collection(
            $this->service->paginate($entity),
        );
    }

    public function store(
        Entity $entity,
        StoreVenueRequest $request,
    ): VenueResource {
        $this->authorize('create', [Venue::class, $entity]);

        return new VenueResource(
            $this->service->create(
                $entity,
                $request->validated(),
            ),
        );
    }

    public function show(
        Entity $entity,
        Venue $venue,
    ): VenueResource {
        $this->authorize('view', [$venue, $entity]);

        return new VenueResource($venue);
    }

    public function update(
        Entity $entity,
        Venue $venue,
        UpdateVenueRequest $request,
    ): VenueResource {
        $this->authorize('update', [$venue, $entity]);

        return new VenueResource(
            $this->service->update(
                $venue,
                $request->validated(),
            ),
        );
    }

    public function destroy(
        Entity $entity,
        Venue $venue,
    ): Response {
        $this->authorize('delete', [$venue, $entity]);

        $this->service->delete($venue);

        return response()->noContent();
    }
}