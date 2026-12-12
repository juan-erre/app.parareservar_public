<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Entity;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\EntityTicketPaymentReceived;
use App\Notifications\PlatformTicketPaymentReceived;
use App\Notifications\ReservationConfirmed;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly TicketService $ticketService,
        private readonly PaymentProviderRegistry $paymentProviderRegistry,
        private readonly GuestCheckoutTokenService $guestCheckoutTokenService,
        private readonly EntityNotificationRecipientService $entityNotificationRecipientService,
    ) {
    }

    public function createPending(
        Entity $entity,
        Order $order,
        ?User $user,
        array $data,
        ?string $guestCheckoutToken = null,
    ): Payment {
        $this->ensureRouteConsistency($entity, $order);

        return DB::transaction(function () use (
            $entity,
            $order,
            $user,
            $data,
            $guestCheckoutToken,
        ): Payment {
            $order = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->user_id !== null) {
                if ($user === null) {
                    throw ValidationException::withMessages([
                        'order' => 'Authentication is required for this order.',
                    ]);
                }

                if ($order->user_id !== $user->id) {
                    throw ValidationException::withMessages([
                        'order' => 'The order does not belong to the authenticated user.',
                    ]);
                }
            } else {
                $this->guestCheckoutTokenService->assertMatches(
                    $guestCheckoutToken,
                    $order->checkout_token_hash,
                );
            }

            if ($order->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages([
                    'order' => 'Only pending orders can receive a payment attempt.',
                ]);
            }

            $hasActivePayment = $order->payments()
                ->whereIn('status', [
                    PaymentStatus::Pending,
                    PaymentStatus::Processing,
                ])
                ->exists();

            if ($hasActivePayment) {
                throw ValidationException::withMessages([
                    'payment' => 'This order already has an active payment attempt.',
                ]);
            }

            $amount = round((float) $order->total, 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'order' => 'A zero-total order does not require a payment.',
                ]);
            }

            $provider = $this->paymentProviderRegistry->resolve(
                $data['provider'],
            );

            $payment = Payment::create([
                'order_id' => $order->id,
                'provider' => $provider->name(),
                'status' => PaymentStatus::Pending,
                'amount' => $order->total,
                'payment_method' => $data['payment_method'] ?? null,
                'metadata' => $data['metadata'] ?? null,
            ]);

            $providerResult = $provider->create($payment);

            $payment->update([
                'provider_payment_id' => $providerResult->providerPaymentId,
                'metadata' => array_merge(
                    $payment->metadata ?? [],
                    $providerResult->metadata,
                ),
            ]);

            return $payment->fresh();
        });
    }

    private function ensureRouteConsistency(
        Entity $entity,
        Order $order,
    ): void {
        if ($order->entity_id !== $entity->id) {
            throw ValidationException::withMessages([
                'order' => 'The order does not belong to the entity.',
            ]);
        }
    }

    public function markPaid(
        Payment $payment,
        ?string $providerPaymentId = null,
    ): Payment {
        return DB::transaction(function () use (
            $payment,
            $providerPaymentId,
        ): Payment {
            // Lectura inicial sin bloqueo para conocer las relaciones.
            $paymentReference = Payment::query()
                ->whereKey($payment->id)
                ->firstOrFail();

            $orderReference = Order::query()
                ->whereKey($paymentReference->order_id)
                ->firstOrFail();

            // Orden de bloqueos: Reservation -> Order -> Payment.
            $reservation = null;

            if ($orderReference->reservation_id !== null) {
                $reservation = Reservation::query()
                    ->whereKey($orderReference->reservation_id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $order = Order::query()
                ->whereKey($orderReference->id)
                ->lockForUpdate()
                ->firstOrFail();

            $payment = Payment::query()
                ->whereKey($paymentReference->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Comprobar que las relaciones siguen siendo coherentes.
            if ($payment->order_id !== $order->id) {
                throw ValidationException::withMessages([
                    'payment' => 'The payment does not belong to the order.',
                ]);
            }

            if ($order->reservation_id !== $orderReference->reservation_id) {
                throw ValidationException::withMessages([
                    'order' => 'The order reservation has changed.',
                ]);
            }

            if (
                $reservation !== null
                && $reservation->id !== $order->reservation_id
            ) {
                throw ValidationException::withMessages([
                    'reservation' => 'The reservation does not belong to the order.',
                ]);
            }

            if (
                $reservation !== null
                && $reservation->status !== ReservationStatus::Pending
            ) {
                throw ValidationException::withMessages([
                    'reservation' => 'The reservation is not pending.',
                ]);
            }

            if ($payment->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages([
                    'payment' => 'Only pending payments can be marked as paid.',
                ]);
            }

            if ($order->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages([
                    'order' => 'Only pending orders can be marked as paid.',
                ]);
            }

            $paymentAmount = round((float) $payment->amount, 2);
            $orderTotal = round((float) $order->total, 2);

            if ($paymentAmount !== $orderTotal) {
                throw ValidationException::withMessages([
                    'payment' => 'The payment amount does not match the order total.',
                ]);
            }

            $now = now();

            $paymentData = [
                'status' => PaymentStatus::Paid,
                'paid_at' => $now,
                'failed_at' => null,
                'cancelled_at' => null,
            ];

            if ($providerPaymentId !== null) {
                $paymentData['provider_payment_id'] = $providerPaymentId;
            }

            $payment->update($paymentData);

            $order->update([
                'status' => OrderStatus::Paid,
                'paid_at' => $now,
            ]);

            if ($reservation !== null) {
                $reservation->update([
                    'status' => ReservationStatus::Confirmed,
                ]);
            }

            $this->ticketService->issueForOrder($order);

            // Programar la confirmación al comprador después del commit.
            if ($reservation !== null) {
                $this->scheduleReservationConfirmation($reservation);
            }

            $order->loadMissing([
                'entity',
                'user',
                'reservation',
            ]);

            $buyerName = $order->user !== null
                ? trim(
                    $order->user->first_name
                    . ' '
                    . $order->user->last_name,
                )
                : $order->guest_name;

            $buyerEmail = $order->user?->email
                ?? $order->guest_email;

            // Notificación para administradores de la plataforma.
            app(SafeNotificationSender::class)->sendToMany(
                User::query()
                    ->where('is_platform_admin', true)
                    ->get(),
                new PlatformTicketPaymentReceived(
                    paymentId: $payment->id,
                    orderId: $order->id,
                    orderNumber: $order->number,
                    entityId: $order->entity_id,
                    entityName: $order->entity->name,
                    amount: $payment->amount,
                    userId: $order->user_id,
                    buyerName: $buyerName !== '' ? $buyerName : null,
                    buyerEmail: $buyerEmail,
                ),
                'payment.ticket_received.platform_admin',
                [
                    'payment_id' => $payment->id,
                    'order_id' => $order->id,
                    'entity_id' => $order->entity_id,
                ],
            );

            // Notificación para los miembros activos de la entidad.
            $entity = $order->entity;

            if ($entity !== null) {
                $recipients = $this->entityNotificationRecipientService
                    ->recipients($entity);

                if ($recipients->isNotEmpty()) {
                    $notification = new EntityTicketPaymentReceived(
                        paymentId: $payment->id,
                        orderId: $order->id,
                        orderNumber: $order->number,
                        entityId: $order->entity_id,
                        entityName: $entity->name,
                        amount: (string) $payment->amount,
                        userId: $order->user_id,
                        buyerName: $buyerName !== '' ? $buyerName : null,
                        buyerEmail: $buyerEmail,
                    );

                    DB::afterCommit(function () use (
                        $recipients,
                        $notification,
                    ): void {
                        app(SafeNotificationSender::class)->sendToMany(
                            $recipients,
                            $notification,
                            'payment.ticket_received.entity_members',
                            [
                                'payment_id' => $payment->id,
                                'order_id' => $order->id,
                                'entity_id' => $order->entity_id,
                            ],
                        );
                    });
                }
            }

            return $payment->fresh();
        });
    }

    /**
     * Programa la confirmación de reserva para el comprador.
     *
     * Evita notificaciones duplicadas y ejecuta el envío
     * únicamente después de confirmar la transacción.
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
                    NotificationFacade::route('mail', $reservation->guest_email),
                    $notification,
                    'reservation.confirmed_guest',
                    ['reservation_id' => $reservation->id],
                );
            }
        });
    }
}
