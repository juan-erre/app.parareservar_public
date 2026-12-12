<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreActivityCategoryRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateActivityCategoryRequest;
use App\Http\Resources\Api\V1\Tenant\ActivityCategoryResource;
use App\Models\ActivityCategory;
use App\Models\Entity;
use App\Services\ActivityCategoryService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActivityCategoryController extends Controller
{
    public function __construct(
        private readonly ActivityCategoryService $service,
    ) {
    }

    public function index(
        Entity $entity,
        Request $request,
    ): AnonymousResourceCollection {
        $this->authorize(
            'viewAny',
            [ActivityCategory::class, $entity],
        );

        $perPage = min(
            max($request->integer('per_page', 20), 1),
            100,
        );

        $categories = ActivityCategory::query()
            ->where('entity_id', $entity->id)
            ->orderBy('sort_order')
            ->orderBy('name_es')
            ->paginate($perPage);

        return ActivityCategoryResource::collection($categories);
    }

    public function store(
        Entity $entity,
        StoreActivityCategoryRequest $request,
    ): ActivityCategoryResource {
        $this->authorize(
            'create',
            [ActivityCategory::class, $entity],
        );

        return new ActivityCategoryResource(
            $this->service->create(
                $entity,
                $request->validated(),
            ),
        );
    }

    public function show(
        Entity $entity,
        ActivityCategory $category,
    ): ActivityCategoryResource {
        $this->authorize(
            'view',
            [$category, $entity],
        );

        return new ActivityCategoryResource(
            $this->service->show(
                $entity,
                $category,
            ),
        );
    }

    public function update(
        Entity $entity,
        ActivityCategory $category,
        UpdateActivityCategoryRequest $request,
    ): ActivityCategoryResource {
        $this->authorize(
            'update',
            [$category, $entity],
        );

        return new ActivityCategoryResource(
            $this->service->update(
                $entity,
                $category,
                $request->validated(),
            ),
        );
    }

    public function destroy(
        Entity $entity,
        ActivityCategory $category,
    ): Response {
        $this->authorize(
            'delete',
            [$category, $entity],
        );

        $this->service->delete(
            $entity,
            $category,
        );

        return response()->noContent();
    }
}