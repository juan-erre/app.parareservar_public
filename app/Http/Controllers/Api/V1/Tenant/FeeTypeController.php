<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreFeeTypeRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateFeeTypeRequest;
use App\Http\Resources\Api\V1\Tenant\FeeTypeResource;
use App\Models\Entity;
use App\Models\FeeType;
use App\Services\FeeTypeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FeeTypeController extends Controller
{
    public function __construct(
        private readonly FeeTypeService $feeTypeService,
    ) {
    }

    public function index(
        Entity $entity,
        Request $request,
    ) {
        $this->authorize('viewAny', FeeType::class);

        $perPage = min(
            max($request->integer('per_page', 20), 1),
            100,
        );

        $feeTypes = FeeType::query()
            ->where('entity_id', $entity->id)
            ->orderBy('id')
            ->paginate($perPage);

        return FeeTypeResource::collection($feeTypes);
    }

    public function store(
        Entity $entity,
        StoreFeeTypeRequest $request,
    ) {
        $feeType = $this->feeTypeService->create(
            $request->validated(),
        );

        return (new FeeTypeResource($feeType))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        Entity $entity,
        FeeType $feeType,
    ) {
        $this->authorize('view', $feeType);

        return new FeeTypeResource($feeType);
    }

    public function update(
        Entity $entity,
        UpdateFeeTypeRequest $request,
        FeeType $feeType,
    ) {
        $this->authorize('update', $feeType);

        $feeType = $this->feeTypeService->update(
            $feeType,
            $request->validated(),
        );

        return new FeeTypeResource($feeType);
    }

    public function destroy(
        Entity $entity,
        FeeType $feeType,
    ): Response {
        $this->authorize('delete', $feeType);

        $this->feeTypeService->delete($feeType);

        return response()->noContent();
    }
}