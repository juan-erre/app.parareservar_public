<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\ActivitySessionStatus;
use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionSeatStatus;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\Entity;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\ReservationItemSeat;
use App\Models\SessionSeat;
use App\Models\SessionTicketType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Enums\PaymentStatus;
use App\Models\Payment;

class ReservationService
{
    public function __construct(
        private readonly FeeCalculator $feeCalculator,
        private readonly EntityPlanService $entityPlanService,
        private readonly PlanCommissionCalculator $planCommissionCalculator,
        private readonly PvpTaxCalculator $pvpTaxCalculator,
        private readonly GuestCheckoutTokenService $guestCheckoutTokenService,
    ) {
    }

    public function create(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
        ?User $user,
        array $data,
    ): Reservation {
        $this->ensureRouteConsistency(
            $entity,
            $activity,
            $session,
        );

        return DB::transaction(function () use (
            $entity,
            $activity,
            $session,
            $user,
            $data,
        ) {
            $session = ActivitySession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSessionSaleable($session);

            $items = collect($data['items']);

            $ticketTypeIds = $items
                ->pluck('session_ticket_type_id')
                ->map(fn ($id) => (int) $id);

            if (
                $ticketTypeIds->count()
                !== $ticketTypeIds->unique()->count()
            ) {
                throw ValidationException::withMessages([
                    'items' =>
                        'A ticket type may only appear once per reservation.',
                ]);
            }

            $sessionTicketTypes = SessionTicketType::query()
                ->with('ticketType')
                ->where('activity_session_id', $session->id)
                ->whereIn('id', $ticketTypeIds->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if (
                $sessionTicketTypes->count()
                !== $ticketTypeIds->count()
            ) {
                throw ValidationException::withMessages([
                    'items' =>
                        'One or more ticket types are not available for this session.',
                ]);
            }

            $now = now();

            foreach ($sessionTicketTypes as $sessionTicketType) {
                $this->ensureTicketTypeSaleable(
                    $sessionTicketType,
                    $now,
                );

                $this->ensureFreeTicketType(
                    $sessionTicketType,
                    $entity,
                );
            }

            $requestedSessionQuantity = $items->sum(
                fn (array $item) => (int) $item['quantity'],
            );

            $currentSessionQuantity = $this
                ->reservedQuantityForSession(
                    $session->id,
                    $now,
                );

            if (
                $session->capacity !== null
                && $currentSessionQuantity
                    + $requestedSessionQuantity
                    > $session->capacity
            ) {
                throw ValidationException::withMessages([
                    'items' =>
                        'The session does not have enough capacity.',
                ]);
            }

            $reservedByTicketType = $this
                ->reservedQuantitiesByTicketType(
                    $ticketTypeIds->all(),
                    $session->id,
                    $now,
                );

            foreach ($items as $item) {
                $sessionTicketType = $sessionTicketTypes
                    ->get((int) $item['session_ticket_type_id']);

                $quantity = filter_var(
                    $item['quantity'] ?? null,
                    FILTER_VALIDATE_INT,
                );

                if ($quantity === false || $quantity < 1) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'The quantity must be a positive whole number.',
                    ]);
                }

                if (
                    $sessionTicketType->max_quantity !== null
                    && $quantity > $sessionTicketType->max_quantity
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            "The quantity exceeds the maximum allowed for ticket type {$sessionTicketType->id}.",
                    ]);
                }

                if ($quantity < $sessionTicketType->min_quantity) {
                    throw ValidationException::withMessages([
                        'items' =>
                            "The quantity is below the minimum allowed for ticket type {$sessionTicketType->id}.",
                    ]);
                }

                if (
                    $sessionTicketType->capacity !== null
                    && (
                        ($reservedByTicketType[$sessionTicketType->id] ?? 0)
                        + $quantity
                    ) > $sessionTicketType->capacity
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            "The ticket type {$sessionTicketType->id} does not have enough capacity.",
                    ]);
                }
            }

            $allSeatIds = [];

            foreach ($items as $item) {
                foreach (
                    $item['session_seat_ids'] ?? []
                    as $seatId
                ) {
                    $seatId = (int) $seatId;

                    if (in_array($seatId, $allSeatIds, true)) {
                        throw ValidationException::withMessages([
                            'items' =>
                                'A seat cannot be included more than once in a reservation.',
                        ]);
                    }

                    $allSeatIds[] = $seatId;
                }
            }

            $lockedSeats = collect();

            if ($allSeatIds !== []) {
                $lockedSeats = SessionSeat::query()
                    ->where(
                        'activity_session_id',
                        $session->id,
                    )
                    ->whereIn('id', $allSeatIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if (
                    $lockedSeats->count()
                    !== count($allSeatIds)
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'One or more selected seats are invalid.',
                    ]);
                }

                foreach ($items as $item) {
                    $sessionTicketTypeId =
                        (int) $item['session_ticket_type_id'];

                    $seatIds = array_map(
                        'intval',
                        $item['session_seat_ids'] ?? [],
                    );

                    if ($seatIds !== []) {
                        if (
                            count($seatIds)
                            !== (int) $item['quantity']
                        ) {
                            throw ValidationException::withMessages([
                                'items' =>
                                    'The number of selected seats must match the quantity.',
                            ]);
                        }

                        foreach ($seatIds as $seatId) {
                            /** @var SessionSeat $seat */
                            $seat = $lockedSeats->get($seatId);

                            if (
                                $seat->status
                                !== SessionSeatStatus::Available
                            ) {
                                throw ValidationException::withMessages([
                                    'items' =>
                                        "Seat {$seatId} is no longer available.",
                                ]);
                            }

                            if (
                                $seat->session_ticket_type_id !== null
                                && $seat->session_ticket_type_id
                                    !== $sessionTicketTypeId
                            ) {
                                throw ValidationException::withMessages([
                                    'items' =>
                                        "Seat {$seatId} is not valid for this ticket type.",
                                ]);
                            }
                        }
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Token de checkout
            |--------------------------------------------------------------------------
            |
            | Solo se genera para compradores invitados.
            | El mismo token acompañará reservation -> order -> payment.
            |
            */

            $guestToken = null;
            $checkoutTokenHash = null;

            if ($user === null) {
                $guestToken = $this->guestCheckoutTokenService->issue();
                $checkoutTokenHash = $guestToken['hash'];
            }

            $reservationItems = [];

            $subtotal = 0.00;
            $tax = 0.00;
            $fees = 0.00;
            $feeTax = 0.00;
            $donation = 0.00;
            $platformCommission = 0.00;

            foreach ($items as $item) {
                $sessionTicketType = $sessionTicketTypes->get(
                    (int) $item['session_ticket_type_id'],
                );

                $quantity = (int) $item['quantity'];

                /*
                 * En esta versión todas las entradas disponibles son
                 * gratuitas. No se calculan impuestos, comisiones,
                 * donaciones ni gastos adicionales.
                 */
                $unitPvp = 0.00;
                $taxRate = 0.00;
                $itemSubtotal = 0.00;
                $itemTax = 0.00;
                $itemFees = 0.00;
                $itemFeeTax = 0.00;
                $itemDonation = 0.00;
                $itemPlatformCommission = 0.00;
                $itemTotal = 0.00;

                $reservationItems[] = [
                    'session_ticket_type' => $sessionTicketType,
                    'quantity' => $quantity,
                    'unit_price' => $unitPvp,
                    'tax_rate' => $taxRate,
                    'tax' => $itemTax,
                    'fees' => $itemFees,
                    'fee_tax' => $itemFeeTax,
                    'donation' => $itemDonation,
                    'platform_commission' => $itemPlatformCommission,
                    'subtotal' => $itemSubtotal,
                    'total' => $itemTotal,
                    'fee_items' => [],
                    'session_seat_ids' => array_map(
                        'intval',
                        $item['session_seat_ids'] ?? [],
                    ),
                ];
            }

            $reservation = Reservation::create([
                'entity_id' => $entity->id,
                'user_id' => $user?->id,

                'guest_name' => $user === null
                    ? $data['guest_name']
                    : null,

                'guest_email' => $user === null
                    ? $data['guest_email']
                    : null,

                'guest_phone' => $user === null
                    ? ($data['guest_phone'] ?? null)
                    : null,

                'checkout_token_hash' => $checkoutTokenHash,

                'activity_id' => $activity->id,
                'activity_session_id' => $session->id,
                'status' => ReservationStatus::Pending,
                'expires_at' => now()->addMinutes(
                    (int) config(
                        'booking.reservation_hold_minutes',
                        15,
                    ),
                ),

                'subtotal' => round($subtotal, 2),
                'discount' => 0,
                'tax' => round($tax, 2),
                'fees' => round($fees, 2),
                'fee_tax' => round($feeTax, 2),
                'donation' => round($donation, 2),
                'platform_commission' => round(
                    $platformCommission,
                    2,
                ),
                'total' => round(
                    $subtotal
                    + $tax
                    + $fees
                    + $feeTax
                    + $donation,
                    2,
                ),
            ]);

            foreach ($reservationItems as $itemData) {
                /** @var ReservationItem $reservationItem */
                $reservationItem = $reservation
                    ->items()
                    ->create([
                        'session_ticket_type_id' =>
                            $itemData[
                                'session_ticket_type'
                            ]->id,

                        'quantity' =>
                            $itemData['quantity'],

                        'unit_price' =>
                            $itemData['unit_price'],

                        'tax_rate' =>
                            $itemData['tax_rate'],

                        'tax' =>
                            $itemData['tax'],

                        'fees' =>
                            $itemData['fees'],

                        'fee_tax' =>
                            $itemData['fee_tax'],

                        'donation' =>
                            $itemData['donation'],

                        'subtotal' =>
                            $itemData['subtotal'],

                        'platform_commission' =>
                            $itemData['platform_commission'],

                        'total' =>
                            $itemData['total'],
                    ]);

                foreach ($itemData['fee_items'] as $feeItem) {
                    $reservationItem
                        ->fees()
                        ->create($feeItem);
                }

                foreach ($itemData['session_seat_ids'] as $seatId) {
                    ReservationItemSeat::create([
                        'reservation_item_id' =>
                            $reservationItem->id,

                        'session_seat_id' =>
                            $seatId,
                    ]);

                    $lockedSeats
                        ->get($seatId)
                        ->update([
                            'status' =>
                                SessionSeatStatus::Reserved,
                        ]);
                }
            }

            $reservation->load([
                'items.sessionTicketType.ticketType',
                'items.seats.sessionSeat.seat',
            ]);

            if ($guestToken !== null) {
                $reservation->setAttribute(
                    'checkout_token_plain',
                    $guestToken['plain'],
                );
            }

            return $reservation;
        });
    }

    public function cancel(
        Reservation $reservation,
    ): Reservation {
        return DB::transaction(
            function () use ($reservation) {
                $reservation = Reservation::query()
                    ->lockForUpdate()
                    ->findOrFail($reservation->id);

                if (
                    $reservation->status
                    !== ReservationStatus::Pending
                ) {
                    throw ValidationException::withMessages([
                        'status' =>
                            'Only pending reservations can be cancelled.',
                    ]);
                }

                $pendingOrderExists = Order::query()
                    ->where('reservation_id', $reservation->id)
                    ->where('status', OrderStatus::Pending->value)
                    ->lockForUpdate()
                    ->exists();

                if ($pendingOrderExists) {
                    throw ValidationException::withMessages([
                        'reservation' =>
                            'A reservation with a pending order cannot be cancelled.',
                    ]);
                }

                $this->releaseSeats($reservation);

                $reservation->update([
                    'status' => ReservationStatus::Cancelled,
                    'cancelled_at' => now(),
                ]);

                return $reservation->fresh([
                    'items.sessionTicketType.ticketType',
                    'items.seats.sessionSeat.seat',
                ]);
            },
        );
    }


    public function expire(Reservation $reservation): bool
    {
        return DB::transaction(function () use ($reservation): bool {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->id);

            if (
                $reservation->status !== ReservationStatus::Pending
                || $reservation->expires_at->isFuture()
            ) {
                return false;
            }

            $order = Order::query()
                ->where('reservation_id', $reservation->id)
                ->lockForUpdate()
                ->first();

            if ($order !== null) {
                if (! in_array($order->status, [
                    OrderStatus::Pending,
                    OrderStatus::Cancelled,
                ], true)) {
                    return false;
                }

                $payments = Payment::query()
                    ->where('order_id', $order->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($payments as $payment) {
                    if (! in_array($payment->status, [
                        PaymentStatus::Failed,
                        PaymentStatus::Cancelled,
                    ], true)) {
                        return false;
                    }
                }

                if ($order->status === OrderStatus::Pending) {
                    $order->update([
                        'status' => OrderStatus::Cancelled,
                        'cancelled_at' => now(),
                    ]);
                }
            }

            $this->releaseSeats($reservation);

            $reservation->update([
                'status' => ReservationStatus::Expired,
                'expired_at' => now(),
            ]);

            return true;
        });
    }


    private function ensureRouteConsistency(
        Entity $entity,
        Activity $activity,
        ActivitySession $session,
    ): void {
        if (
            $activity->entity_id !== $entity->id
            || $session->activity_id !== $activity->id
        ) {
            abort(404);
        }
    }

    private function ensureSessionSaleable(
        ActivitySession $session,
    ): void {
        if (
            ! in_array(
                $session->status,
                [
                    ActivitySessionStatus::Scheduled,
                    ActivitySessionStatus::Open,
                ],
                true,
            )
        ) {
            throw ValidationException::withMessages([
                'session' =>
                    'This session is not available for reservations.',
            ]);
        }

        $now = now();

        if ($session->sales_start_at !== null && $session->sales_start_at->gt($now)) {
            throw ValidationException::withMessages([
                'session' =>
                    'Reservations for this session are not open yet.',
            ]);
        }

        if ($session->sales_end_at !== null && $session->sales_end_at->lt($now)) {
            throw ValidationException::withMessages([
                'session' =>
                    'The reservation period for this session has ended.',
            ]);
        }

        if ($session->starts_at === null || $session->starts_at->lte($now)) {
            throw ValidationException::withMessages([
                'session' =>
                    'Reservations are no longer available because this session has already started.',
            ]);
        }
    }

    private function ensureTicketTypeSaleable(
        SessionTicketType $sessionTicketType,
        $now,
    ): void {
        if (
            $sessionTicketType->status
            !== ActiveStatus::Active
        ) {
            throw ValidationException::withMessages([
                'items' =>
                    "Ticket type {$sessionTicketType->id} is inactive.",
            ]);
        }

        if (
            $sessionTicketType->sales_start_at !== null
            && $sessionTicketType->sales_start_at->gt($now)
        ) {
            throw ValidationException::withMessages([
                'items' =>
                    "Ticket type {$sessionTicketType->id} is not yet on sale.",
            ]);
        }

        if (
            $sessionTicketType->sales_end_at !== null
            && $sessionTicketType->sales_end_at->lt($now)
        ) {
            throw ValidationException::withMessages([
                'items' =>
                    "Ticket type {$sessionTicketType->id} is no longer on sale.",
            ]);
        }
    }

    private function ensureFreeTicketType(
        SessionTicketType $sessionTicketType,
        Entity $entity,
    ): void {
        $ticketType = $sessionTicketType->ticketType;

        if (
            $ticketType === null
            || (int) $ticketType->entity_id !== (int) $entity->id
            || $ticketType->status !== ActiveStatus::Active
            || (bool) $ticketType->is_nominative
            || (bool) $ticketType->is_transferable
            || (float) $sessionTicketType->price !== 0.0
            || (float) $sessionTicketType->tax_rate !== 0.0
        ) {
            throw ValidationException::withMessages([
                'items' =>
                    'Only the active, free, non-nominative and non-transferable ticket type is available.',
            ]);
        }
    }

    private function reservedQuantityForSession(
        int $sessionId,
        $now,
    ): int {
        return (int) ReservationItem::query()
            ->whereHas(
                'reservation',
                function ($query) use (
                    $sessionId,
                    $now,
                ) {
                    $query
                        ->where(
                            'activity_session_id',
                            $sessionId,
                        )
                        ->where(
                            function ($query) use ($now) {
                                $query
                                    ->where(
                                        'status',
                                        ReservationStatus
                                            ::Confirmed
                                            ->value,
                                    )
                                    ->orWhere(
                                        function ($query) use ($now) {
                                            $query
                                                ->where(
                                                    'status',
                                                    ReservationStatus
                                                        ::Pending
                                                        ->value,
                                                )
                                                ->where(
                                                    function ($query) use (
                                                        $now
                                                    ) {
                                                        $query
                                                            ->where(
                                                                'expires_at',
                                                                '>',
                                                                $now,
                                                            )
                                                            ->orWhereHas(
                                                                'order',
                                                                function (
                                                                    $query
                                                                ) {
                                                                    $query->where(
                                                                        'status',
                                                                        OrderStatus
                                                                            ::Pending
                                                                            ->value,
                                                                    );
                                                                },
                                                            );
                                                    },
                                                );
                                        },
                                    );
                            },
                        );
                },
            )
            ->sum('quantity');
    }

    private function reservedQuantitiesByTicketType(
        array $ticketTypeIds,
        int $sessionId,
        $now,
    ): array {
        return ReservationItem::query()
            ->selectRaw(
                'session_ticket_type_id, SUM(quantity) as quantity',
            )
            ->whereIn(
                'session_ticket_type_id',
                $ticketTypeIds,
            )
            ->whereHas(
                'reservation',
                function ($query) use (
                    $sessionId,
                    $now,
                ) {
                    $query
                        ->where(
                            'activity_session_id',
                            $sessionId,
                        )
                        ->where(
                            function ($query) use ($now) {
                                $query
                                    ->where(
                                        'status',
                                        ReservationStatus
                                            ::Confirmed
                                            ->value,
                                    )
                                    ->orWhere(
                                        function ($query) use ($now) {
                                            $query
                                                ->where(
                                                    'status',
                                                    ReservationStatus
                                                        ::Pending
                                                        ->value,
                                                )
                                                ->where(
                                                    function ($query) use (
                                                        $now
                                                    ) {
                                                        $query
                                                            ->where(
                                                                'expires_at',
                                                                '>',
                                                                $now,
                                                            )
                                                            ->orWhereHas(
                                                                'order',
                                                                function (
                                                                    $query
                                                                ) {
                                                                    $query->where(
                                                                        'status',
                                                                        OrderStatus
                                                                            ::Pending
                                                                            ->value,
                                                                    );
                                                                },
                                                            );
                                                    },
                                                );
                                        },
                                    );
                            },
                        );
                },
            )
            ->groupBy('session_ticket_type_id')
            ->pluck(
                'quantity',
                'session_ticket_type_id',
            )
            ->map(
                fn ($quantity) => (int) $quantity,
            )
            ->all();
    }

    private function releaseSeats(
        Reservation $reservation,
    ): void {
        $sessionSeatIds = $reservation
            ->items()
            ->with('seats')
            ->get()
            ->flatMap(
                fn ($item) =>
                    $item->seats->pluck(
                        'session_seat_id',
                    ),
            )
            ->unique()
            ->values();

        if ($sessionSeatIds->isEmpty()) {
            return;
        }

        $seats = SessionSeat::query()
            ->whereIn(
                'id',
                $sessionSeatIds->all(),
            )
            ->lockForUpdate()
            ->get();

        foreach ($seats as $seat) {
            if (
                $seat->status
                === SessionSeatStatus::Reserved
            ) {
                $seat->update([
                    'status' =>
                        SessionSeatStatus::Available,
                ]);
            }
        }
    }
}