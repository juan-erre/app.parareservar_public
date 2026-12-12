<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Buyer\StorePreEntityRequest;
use App\Http\Resources\Api\V1\Buyer\PreEntityResource;
use App\Models\PreEntity;
use App\Models\User;
use App\Services\PreEntityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PreEntityController extends Controller
{
    public function index(
        Request $request,
    ): AnonymousResourceCollection {
        /** @var User $user */
        $user = $request->user();

        $preEntities = PreEntity::query()
            ->where('user_id', $user->getKey())
            ->latest()
            ->paginate(15);

        return PreEntityResource::collection($preEntities);
    }

    public function store(
        StorePreEntityRequest $request,
        PreEntityService $preEntityService,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $preEntity = $preEntityService->create(
            $user,
            $request->validated(),
        );

        return (new PreEntityResource($preEntity))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        Request $request,
        int $preEntity,
    ): PreEntityResource {
        /** @var User $user */
        $user = $request->user();

        $record = PreEntity::query()
            ->where('user_id', $user->getKey())
            ->findOrFail($preEntity);

        return new PreEntityResource($record);
    }
}