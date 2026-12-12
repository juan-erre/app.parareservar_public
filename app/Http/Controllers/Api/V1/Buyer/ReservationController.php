<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Buyer\StoreReservationRequest;
use App\Http\Resources\Api\V1\Buyer\ReservationResource;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\Entity;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $service,
    ) {
    }

    /**
     * Historial global de reservas del comprador autenticado.
     */
    public function index(
        Request $request,
    ): AnonymousResourceCollection {
        $perPage = min(
            max($request->integer('per_page', 15), 1),
            100,
        );

        $reservations = Reservation::query()
            ->where('user_id', $request->user()->getKey())
            ->with([
                'activity',
                'activitySession',
                'items.sessionTicketType.ticketType',
                'items.seats.sessionSeat.seat',
            ])
            ->latest('id')
            ->paginate($perPage);

        return ReservationResource::collection($reservations);
    }

    /**
     * Historial de reservas del comprador dentro de una entidad.
     */
    public function entityIndex(
        Entity $entity,
        Request $request,
    ): AnonymousResourceCollection {
        $perPage = min(
            max($request->integer('per_page', 15), 1),
            100,
        );

        $reservations = Reservation::query()
            ->where('entity_id', $entity->id)
            ->where('user_id', $request->user()->getKey())
            ->with([
                'activity',
                'activitySession',
                'items.sessionTicketType.ticketType',
                'items.seats.sessionSeat.seat',
            ])
            ->latest('id')
            ->paginate($perPage);

        return ReservationResource::collection($reservations);
    }

    /**
     * Crea una reserva temporal.
     */
    public function store(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        StoreReservationRequest $request,
    ): JsonResponse {
        $user = $request->user();

        if ($user !== null) {
            $this->authorize(
                'create',
                Reservation::class,
            );
        }

        $reservation = $this->service->create(
            $entity,
            $activity,
            $session,
            $user,
            $request->validated(),
        );

        $reservation->loadMissing([
            'activity',
            'activitySession',
            'items.sessionTicketType.ticketType',
            'items.seats.sessionSeat.seat',
        ]);

        return (new ReservationResource($reservation))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Consulta una reserva propia.
     */
    public function show(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        Reservation $reservation,
    ): ReservationResource {
        $this->authorize('view', $reservation);

        return new ReservationResource(
            $reservation->load([
                'activity',
                'activitySession',
                'items.sessionTicketType.ticketType',
                'items.seats.sessionSeat.seat',
            ]),
        );
    }

    /**
     * Cancela una reserva propia.
     */
    public function destroy(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        Reservation $reservation,
    ): JsonResponse {
        $this->authorize('cancel', $reservation);

        $this->service->cancel($reservation);

        return response()->noContent();
    }
}
