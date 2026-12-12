<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreEntitySettingRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateEntitySettingRequest;
use App\Http\Resources\Api\V1\Tenant\EntitySettingResource;
use App\Models\Entity;
use App\Models\EntitySetting;
use App\Services\EntitySettingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EntitySettingController extends Controller
{
    public function __construct(
        private readonly EntitySettingService $service,
    ) {
    }

    public function index(
        Entity $entity,
        Request $request,
    ): AnonymousResourceCollection {
        $this->authorize('viewAny', EntitySetting::class);

        $section = $request->query('section');

        return EntitySettingResource::collection(
            $this->service->paginate($entity, $section)
        );
    }

    public function store(
        Entity $entity,
        StoreEntitySettingRequest $request,
    ): EntitySettingResource {
        $this->authorize('create', EntitySetting::class);

        $setting = $this->service->create(
            $entity,
            $request->validated(),
        );

        return new EntitySettingResource($setting);
    }

    public function show(
        Entity $entity,
        EntitySetting $setting,
    ): EntitySettingResource {
        $this->authorize('view', $setting);

        return new EntitySettingResource($setting);
    }

    public function update(
        Entity $entity,
        EntitySetting $setting,
        UpdateEntitySettingRequest $request,
    ): EntitySettingResource {
        $this->authorize('update', $setting);

        $setting = $this->service->update(
            $setting,
            $request->validated(),
        );

        return new EntitySettingResource($setting);
    }
}