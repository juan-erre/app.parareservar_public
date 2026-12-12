<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\Order;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    /**
     * La consulta de tickets no está disponible para compradores.
     */
    public function index(Entity $entity): JsonResponse
    {
        return $this->ticketsNotAvailable();
    }

    /**
     * La consulta individual de tickets no está disponible.
     */
    public function show(
        Entity $entity,
        Ticket $ticket,
    ): JsonResponse {
        return $this->ticketsNotAvailable();
    }

    /**
     * La consulta de tickets de pedidos de invitados tampoco está disponible.
     */
    public function guestIndex(
        Request $request,
        Entity $entity,
        Order $order,
    ): JsonResponse {
        return $this->ticketsNotAvailable();
    }

    private function ticketsNotAvailable(): JsonResponse
    {
        return response()->json([
            'message' => 'La consulta de tickets no está disponible. Puedes consultar el estado y los detalles de tu reserva.',
        ], 410);
    }
}