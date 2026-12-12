<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreActivityRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateActivityRequest;
use App\Http\Resources\Api\V1\Tenant\ActivityResource;
use App\Models\Activity;
use App\Models\Entity;
use App\Services\ActivityService;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ActivityController extends Controller
{
    public function __construct(
        private readonly ActivityService $activityService,
    ) {
    }

    public function index(
        Entity $entity,
        Request $request,
    ) {
        $this->authorize('viewAny', Activity::class);

        $perPage = min(
            max($request->integer('per_page', 20), 1),
            100,
        );

        $activities = Activity::query()
            ->where('entity_id', $entity->id)
            ->with('categories')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return ActivityResource::collection($activities);
    }

    public function store(
        Entity $entity,
        StoreActivityRequest $request,
    ) {
        $activity = $this->activityService->create(
            $request->validated()
        );

        return (new ActivityResource($activity))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        Entity $entity,
        Activity $activity,
    ) {
        $this->authorize('view', $activity);

        return new ActivityResource(
            $activity->load('categories')
        );
    }

    public function update(
        Entity $entity,
        UpdateActivityRequest $request,
        Activity $activity,
    ) {
        $this->authorize('update', $activity);

        $activity = $this->activityService->update(
            $activity,
            $request->validated(),
        );

        return new ActivityResource($activity);
    }

    public function destroy(
        Entity $entity,
        Activity $activity,
    ): Response {
        $this->authorize('delete', $activity);

        $this->activityService->delete($activity);

        return response()->noContent();
    }
}

/// ActivityService se queda responsable de: create, update y delete , y el Controller (ActivityController) de las consultas.
