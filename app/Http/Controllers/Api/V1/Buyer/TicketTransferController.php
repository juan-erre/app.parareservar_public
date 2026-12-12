<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\Ticket;
use App\Models\TicketTransfer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketTransferController extends Controller
{
    public function index(
        Entity $entity,
        Ticket $ticket,
    ): JsonResponse {
        return $this->transfersUnavailable();
    }

    public function store(
        Request $request,
        Entity $entity,
        Ticket $ticket,
    ): JsonResponse {
        return $this->transfersUnavailable();
    }

    public function accept(
        Entity $entity,
        Ticket $ticket,
        TicketTransfer $transfer,
    ): JsonResponse {
        return $this->transfersUnavailable();
    }

    public function reject(
        Entity $entity,
        Ticket $ticket,
        TicketTransfer $transfer,
    ): JsonResponse {
        return $this->transfersUnavailable();
    }

    public function cancel(
        Entity $entity,
        Ticket $ticket,
        TicketTransfer $transfer,
    ): JsonResponse {
        return $this->transfersUnavailable();
    }

    private function transfersUnavailable(): JsonResponse
    {
        return response()->json([
            'message' => 'La transferencia de entradas no está disponible.',
        ], 410);
    }
}
