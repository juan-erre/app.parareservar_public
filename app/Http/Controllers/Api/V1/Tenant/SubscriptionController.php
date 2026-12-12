<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreSubscriptionRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateSubscriptionRequest;
use App\Http\Resources\Api\V1\Tenant\SubscriptionResource;
use App\Models\Entity;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
    ) {
    }

    public function index(
        Entity $entity,
        Request $request,
    ) {
        $this->authorize(
            'viewAny',
            Subscription::class,
        );

        $perPage = min(
            max($request->integer('per_page', 20), 1),
            100,
        );

        $subscriptions = Subscription::query()
            ->where('entity_id', $entity->id)
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return SubscriptionResource::collection(
            $subscriptions,
        );
    }


    public function store(
        Entity $entity,
        StoreSubscriptionRequest $request,
    ) {
        $data = $request->validated();

        $data['starts_at'] = now();

        $subscription = $this->subscriptionService->create($data);

        return (new SubscriptionResource($subscription))
            ->response()
            ->setStatusCode(201);
    }


    public function show(
        Entity $entity,
        Subscription $subscription,
    ) {
        $this->authorize('view', $subscription);

        return new SubscriptionResource($subscription);
    }

    public function update(
        Entity $entity,
        UpdateSubscriptionRequest $request,
        Subscription $subscription,
    ) {
        $this->authorize('update', $subscription);

        $subscription = $this->subscriptionService->update(
            $subscription,
            $request->validated(),
        );

        return new SubscriptionResource($subscription);
    }
}

/// No DELETE: tenemos status y cancelled_at, y el esquema no define un borrado de suscripciones.