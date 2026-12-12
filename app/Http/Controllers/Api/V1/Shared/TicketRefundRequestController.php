<?php

namespace App\Http\Controllers\Api\V1\Shared;

use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\Ticket;
use App\Models\TicketRefundRequest;
use Illuminate\Http\JsonResponse;

class TicketRefundRequestController extends Controller
{
    public function store(
        Entity $entity,
        Ticket $ticket,
    ): JsonResponse {
        return $this->refundRequestsNotAvailable();
    }

    public function index(Entity $entity): JsonResponse
    {
        return $this->refundRequestsNotAvailable();
    }

    public function approve(
        Entity $entity,
        TicketRefundRequest $ticketRefundRequest,
    ): JsonResponse {
        return $this->refundRequestsNotAvailable();
    }

    public function reject(
        Entity $entity,
        TicketRefundRequest $ticketRefundRequest,
    ): JsonResponse {
        return $this->refundRequestsNotAvailable();
    }

    private function refundRequestsNotAvailable(): JsonResponse
    {
        return response()->json([
            'message' => 'Las solicitudes de reembolso de entradas no están disponibles en esta versión.',
        ], 410);
    }
}
