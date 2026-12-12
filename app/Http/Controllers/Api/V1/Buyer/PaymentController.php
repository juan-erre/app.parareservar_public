<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Buyer\StorePaymentRequest;
use App\Models\Entity;
use App\Models\Order;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function store(
        StorePaymentRequest $request,
        Entity $entity,
        Order $order,
    ): JsonResponse {
        return response()->json([
            'message' => 'Los pagos no están disponibles. Las reservas son gratuitas y se confirman sin realizar ningún pago.',
        ], 410);
    }
}
