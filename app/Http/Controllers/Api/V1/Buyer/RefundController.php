<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\JsonResponse;

class RefundController extends Controller
{
    public function store(
        Entity $entity,
        Order $order,
        Payment $payment,
    ): JsonResponse {
        return $this->refundsNotAvailable();
    }

    public function show(
        Entity $entity,
        Order $order,
        Refund $refund,
    ): JsonResponse {
        return $this->refundsNotAvailable();
    }

    public function cancel(
        Entity $entity,
        Order $order,
        Refund $refund,
    ): JsonResponse {
        return $this->refundsNotAvailable();
    }

    private function refundsNotAvailable(): JsonResponse
    {
        return response()->json([
            'message' => 'Los reembolsos económicos no están disponibles en esta versión.',
        ], 410);
    }
}
