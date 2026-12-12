<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Models\Entity;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use App\Notifications\EntityReservationCompleted;
use App\Notifications\ReservationConfirmed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly TicketService $ticketService,
        private readonly GuestCheckoutTokenService $guestCheckoutTokenService,
    ) {
    }

    public function createFromReservation(
        Entity $entity,
        Reservation $reservation,
        ?User $user,
        ?string $guestCheckoutToken = null,
    ): Order {
        return DB::transaction(function () use (
            $entity,
            $reservation,
            $user,
            $guestCheckoutToken,
        ) {
            $reservation = Reservation::query()
                ->with([
                    'items.sessionTicketType.ticketType',
                    'items.feeItems',
                ])
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureReservationBelongsToEntity(
                $entity,
                $reservation,
            );

            /*
            |--------------------------------------------------------------------------
            | Tipo de checkout
            |--------------------------------------------------------------------------
            */

            $isGuestCheckout = $reservation->user_id === null;

            if ($isGuestCheckout) {
                $this->guestCheckoutTokenService->assertMatches(
                    $guestCheckoutToken,
                    $reservation->checkout_token_hash,
                );
            } else {
                if ($user === null) {
                    throw ValidationException::withMessages([
                        'reservation' =>
                            'Authentication is required for this reservation.',
                    ]);
                }

                $this->ensureReservationBelongsToUser(
                    $user,
                    $reservation,
                );
            }

            $this->ensureReservationCanBeOrdered(
                $reservation,
            );

            if ($reservation->order()->exists()) {
                throw ValidationException::withMessages([
                    'reservation' =>
                        'This reservation already has an order.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validación de importes: todas las reservas deben ser gratuitas
            |--------------------------------------------------------------------------
            */

            $this->ensureReservationIsFree($reservation);

            /*
            |--------------------------------------------------------------------------
            | Order
            |--------------------------------------------------------------------------
            */

            $order = Order::create([
                'entity_id' => $entity->id,

                'user_id' => $isGuestCheckout
                    ? null
                    : $user?->id,

                'guest_name' => $isGuestCheckout
                    ? $reservation->guest_name
                    : null,

                'guest_email' => $isGuestCheckout
                    ? $reservation->guest_email
                    : null,

                'guest_phone' => $isGuestCheckout
                    ? $reservation->guest_phone
                    : null,

                'checkout_token_hash' => $isGuestCheckout
                    ? $reservation->checkout_token_hash
                    : null,

                'reservation_id' => $reservation->id,
                'number' => $this->generateOrderNumber(),

                'status' => OrderStatus::Paid,

                'subtotal' => $reservation->subtotal,
                'discount' => $reservation->discount,
                'tax' => $reservation->tax,
                'fees' => $reservation->fees,
                'fee_tax' => $reservation->fee_tax,
                'donation' => $reservation->donation,
                'platform_commission' =>
                    $reservation->platform_commission,
                'total' => $reservation->total,

                'paid_at' => now(),
            ]);

            /*
            |--------------------------------------------------------------------------
            | Order items
            |--------------------------------------------------------------------------
            */

            foreach ($reservation->items as $reservationItem) {
                $orderItem = $order->items()->create([
                    'reservation_item_id' =>
                        $reservationItem->id,

                    'session_ticket_type_id' =>
                        $reservationItem->session_ticket_type_id,

                    'description' =>
                        $this->descriptionForOrderItem(
                            $reservationItem,
                        ),

                    'quantity' =>
                        $reservationItem->quantity,

                    'unit_price' =>
                        $reservationItem->unit_price,

                    'tax_rate' =>
                        $reservationItem->tax_rate,

                    'tax' =>
                        $reservationItem->tax,

                    'fees' =>
                        $reservationItem->fees,

                    'fee_tax' =>
                        $reservationItem->fee_tax,

                    'donation' =>
                        $reservationItem->donation,

                    'platform_commission' =>
                        $reservationItem->platform_commission,

                    'subtotal' =>
                        $reservationItem->subtotal,

                    'total' =>
                        $reservationItem->total,
                ]);

                foreach ($reservationItem->feeItems as $feeItem) {
                    $orderItem->feeItems()->create([
                        'fee_type_id' =>
                            $feeItem->fee_type_id,

                        'description' =>
                            $feeItem->description,

                        'calculation_type' =>
                            $feeItem->calculation_type,

                        'quantity' =>
                            $feeItem->quantity,

                        'rate' =>
                            $feeItem->rate,

                        'amount' =>
                            $feeItem->amount,

                        'tax_rate' =>
                            $feeItem->tax_rate,

                        'tax' =>
                            $feeItem->tax,
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Reserva gratuita confirmada
            |--------------------------------------------------------------------------
            */

            $reservation->update([
                'status' => ReservationStatus::Confirmed,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Emisión interna de tickets y notificaciones
            |--------------------------------------------------------------------------
            */

            $this->ticketService->issueForOrder($order);

            $confirmedReservation = $reservation->fresh();

            $this->scheduleEntityReservationCompletedNotification(
                $confirmedReservation,
            );

            $this->scheduleReservationConfirmation(
                $confirmedReservation,
            );

            $order->load([
                'items',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Token guest
            |--------------------------------------------------------------------------
            */

            if ($isGuestCheckout) {
                $order->setAttribute(
                    'checkout_token_plain',
                    $guestCheckoutToken,
                );
            }

            return $order;
        });
    }

    /**
     * Impide crear pedidos de pago: en esta versión todas las reservas
     * deben tener importes, impuestos y cargos iguales a cero.
     */
    private function ensureReservationIsFree(
        Reservation $reservation,
    ): void {
        $reservationAmountFields = [
            'subtotal',
            'discount',
            'tax',
            'fees',
            'fee_tax',
            'donation',
            'platform_commission',
            'total',
        ];

        foreach ($reservationAmountFields as $field) {
            if (round((float) $reservation->{$field}, 2) !== 0.0) {
                throw ValidationException::withMessages([
                    'reservation' =>
                        'Reservations must be free and cannot contain monetary amounts.',
                ]);
            }
        }

        $itemAmountFields = [
            'unit_price',
            'tax_rate',
            'tax',
            'fees',
            'fee_tax',
            'donation',
            'platform_commission',
            'subtotal',
            'total',
        ];

        foreach ($reservation->items as $reservationItem) {
            foreach ($itemAmountFields as $field) {
                if (
                    round((float) $reservationItem->{$field}, 2) !== 0.0
                ) {
                    throw ValidationException::withMessages([
                        'reservation' =>
                            'Reservation items must be free and cannot contain monetary amounts or tax rates.',
                    ]);
                }
            }

            foreach ($reservationItem->feeItems as $feeItem) {
                if (
                    round((float) $feeItem->amount, 2) !== 0.0
                    || round((float) $feeItem->tax, 2) !== 0.0
                ) {
                    throw ValidationException::withMessages([
                        'reservation' =>
                            'Free reservations cannot contain fee amounts or fee taxes.',
                    ]);
                }
            }
        }
    }

    /**
     * Programa la notificación de reserva completada para Owner, Admin y
     * Manager, únicamente después de que la transacción se haya confirmado.
     */
    private function scheduleEntityReservationCompletedNotification(
        Reservation $reservation,
    ): void {
        $reservationId = $reservation->id;

        DB::afterCommit(function () use ($reservationId): void {
            $reservation = Reservation::query()
                ->with([
                    'entity',
                    'activity',
                    'activitySession',
                    'user',
                    'items',
                ])
                ->find($reservationId);

            if (
                $reservation === null
                || $reservation->status !== ReservationStatus::Confirmed
                || $reservation->entity === null
            ) {
                return;
            }

            $entity = $reservation->entity;
            $activity = $reservation->activity;
            $activitySession = $reservation->activitySession;
            $buyer = $reservation->user;

            $buyerName = $buyer?->name
                ?? $reservation->guest_name;

            $buyerEmail = $buyer?->email
                ?? $reservation->guest_email;

            $notification = new EntityReservationCompleted(
                reservationId: (int) $reservation->id,
                entityId: (int) $entity->id,
                entityName: (string) $entity->name,
                activityName: (string) (
                    $activity?->name_es
                    ?? $activity?->name_en
                    ?? 'Actividad'
                ),
                activitySessionId: (int) (
                    $activitySession?->id
                    ?? 0
                ),
                startsAt: $activitySession?->starts_at?->toIso8601String(),
                quantity: (int) $reservation->items->sum('quantity'),
                userId: $buyer?->id !== null
                    ? (int) $buyer->id
                    : null,
                buyerName: $buyerName,
                buyerEmail: $buyerEmail,
            );

            app(SafeNotificationSender::class)->sendToMany(
                app(EntityNotificationRecipientService::class)
                    ->reservationCompletedRecipients($entity),
                $notification,
                'reservation.entity_reservation_completed',
                [
                    'reservation_id' => $reservation->id,
                    'entity_id' => $entity->id,
                ],
            );
        });
    }

    /**
     * Programa la confirmación una sola vez y después del commit.
     */
    private function scheduleReservationConfirmation(
        Reservation $reservation,
    ): void {
        $updated = Reservation::query()
            ->whereKey($reservation->id)
            ->whereNull('confirmation_sent_at')
            ->update([
                'confirmation_sent_at' => now(),
            ]);

        if ($updated !== 1) {
            return;
        }

        $reservationId = $reservation->id;

        DB::afterCommit(function () use ($reservationId): void {
            $reservation = Reservation::query()
                ->with([
                    'user',
                    'activity',
                    'activitySession.venue',
                    'items',
                ])
                ->find($reservationId);

            if ($reservation === null) {
                return;
            }

            $notification = new ReservationConfirmed($reservation);

            if ($reservation->user !== null) {
                app(SafeNotificationSender::class)->sendTo(
                    $reservation->user,
                    $notification,
                    'reservation.confirmed',
                    [
                        'reservation_id' => $reservation->id,
                        'user_id' => $reservation->user->getKey(),
                    ],
                );

                return;
            }

            if (filled($reservation->guest_email)) {
                app(SafeNotificationSender::class)->sendTo(
                    Notification::route('mail', $reservation->guest_email),
                    $notification,
                    'reservation.confirmed_guest',
                    ['reservation_id' => $reservation->id],
                );
            }
        });
    }

    private function ensureReservationBelongsToEntity(
        Entity $entity,
        Reservation $reservation,
    ): void {
        if (
            $reservation->entity_id
            !== $entity->id
        ) {
            abort(404);
        }
    }

    private function ensureReservationBelongsToUser(
        User $user,
        Reservation $reservation,
    ): void {
        if (
            $reservation->user_id
            !== $user->id
        ) {
            abort(403);
        }
    }

    private function ensureReservationCanBeOrdered(
        Reservation $reservation,
    ): void {
        if (
            $reservation->status
            !== ReservationStatus::Pending
        ) {
            throw ValidationException::withMessages([
                'reservation' =>
                    'Only pending reservations can be converted into orders.',
            ]);
        }

        if ($reservation->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'reservation' =>
                    'This reservation has expired.',
            ]);
        }
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'ORD-'
                . now()->format('YmdHis')
                . '-'
                . strtoupper(
                    substr(
                        bin2hex(
                            random_bytes(5),
                        ),
                        0,
                        10,
                    ),
                );
        } while (
            Order::query()
                ->where('number', $number)
                ->exists()
        );

        return $number;
    }

    private function descriptionForOrderItem(
        ReservationItem $reservationItem,
    ): string {
        $ticketType = $reservationItem
            ->sessionTicketType
            ?->ticketType;

        return $ticketType?->name_es
            ?? 'Ticket';
    }
}
