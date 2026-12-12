<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreActivitySessionRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateActivitySessionRequest;
use App\Http\Resources\Api\V1\Tenant\ActivitySessionResource;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\Entity;
use App\Services\ActivitySessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActivitySessionController extends Controller
{
    public function __construct(
        private readonly ActivitySessionService $service,
    ) {
    }

    public function index(
        Entity $entity,
        Activity $activity,
        Request $request,
    ): AnonymousResourceCollection {
        $this->authorize('viewAny', ActivitySession::class);

        $perPage = min(
            max($request->integer('per_page', 15), 1),
            100,
        );

        $sessions = ActivitySession::query()
            ->where('activity_id', $activity->id)
            ->with('venue')
            ->orderBy('starts_at')
            ->paginate($perPage);

        return ActivitySessionResource::collection($sessions);
    }

    public function store(
        Entity $entity,
        Activity $activity,
        StoreActivitySessionRequest $request,
    ): JsonResponse {
        $this->authorize('create', ActivitySession::class);

        $session = $this->service->create(
            $activity,
            $request->validated(),
        );

        return (new ActivitySessionResource($session))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
    ): ActivitySessionResource {
        $this->authorize('view', $session);

        return new ActivitySessionResource(
            $session->load('venue'),
        );
    }

    public function update(
        Entity $entity,
        Activity $activity,
        UpdateActivitySessionRequest $request,
        ActivitySession $session,
    ): ActivitySessionResource {
        $this->authorize('update', $session);

        $session = $this->service->update(
            $session,
            $request->validated(),
        );

        return new ActivitySessionResource($session);
    }

    public function destroy(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
    ): Response {
        $this->authorize('delete', $session);

        $this->service->delete($session);

        return response()->noContent();
    }
}
