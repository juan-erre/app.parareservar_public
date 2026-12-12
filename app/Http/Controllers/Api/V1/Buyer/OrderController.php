<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Buyer\StoreOrderRequest;
use App\Http\Resources\Api\V1\Buyer\OrderResource;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\Entity;
use App\Models\Order;
use App\Models\Reservation;
use App\Services\OrderService;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $service,
    ) {
    }

    public function store(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        Reservation $reservation,
        StoreOrderRequest $request,
    ): \Illuminate\Http\JsonResponse {
        $user = $request->user();

        if (
            $user !== null
            && $reservation->user_id !== null
        ) {
            $this->authorize(
                'create',
                [Order::class, $reservation],
            );
        }

        $order = $this->service->createFromReservation(
            $entity,
            $reservation,
            $user,
            $request->header('X-Checkout-Token'),
        );

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }
}