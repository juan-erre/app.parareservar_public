<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreVenueSectionRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateVenueSectionRequest;
use App\Http\Resources\Api\V1\Tenant\VenueSectionResource;
use App\Models\Entity;
use App\Models\Venue;
use App\Models\VenueSection;
use App\Services\VenueSectionService;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VenueSectionController extends Controller
{
    public function __construct(
        private readonly VenueSectionService $service,
    ) {
    }

    public function index(
        Entity $entity,
        Venue $venue,
    ): AnonymousResourceCollection {
        $this->authorize(
            'viewAny',
            [VenueSection::class, $entity, $venue],
        );

        return VenueSectionResource::collection(
            $this->service->paginate($venue),
        );
    }

    public function store(
        Entity $entity,
        Venue $venue,
        StoreVenueSectionRequest $request,
    ): VenueSectionResource {
        $this->authorize(
            'create',
            [VenueSection::class, $entity, $venue],
        );

        return new VenueSectionResource(
            $this->service->create(
                $venue,
                $request->validated(),
            ),
        );
    }

    public function show(
        Entity $entity,
        Venue $venue,
        VenueSection $section,
    ): VenueSectionResource {
        $this->authorize(
            'view',
            [$section, $entity, $venue],
        );

        return new VenueSectionResource($section);
    }

    public function update(
        Entity $entity,
        Venue $venue,
        VenueSection $section,
        UpdateVenueSectionRequest $request,
    ): VenueSectionResource {
        $this->authorize(
            'update',
            [$section, $entity, $venue],
        );

        return new VenueSectionResource(
            $this->service->update(
                $section,
                $request->validated(),
            ),
        );
    }

    public function destroy(
        Entity $entity,
        Venue $venue,
        VenueSection $section,
    ): Response {
        $this->authorize(
            'delete',
            [$section, $entity, $venue],
        );

        $this->service->delete($section);

        return response()->noContent();
    }
}