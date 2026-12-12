<?php

namespace App\Services;

use App\Enums\PaymentWebhookEventStatus;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\Refund;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentWebhookEventService
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly RefundService $refundService,
    ) {
    }

    public function process(
        string $provider,
        string $eventId,
        string $eventType,
        array $payload,
    ): PaymentWebhookEvent {
        $event = $this->record(
            provider: $provider,
            eventId: $eventId,
            eventType: $eventType,
            payload: $payload,
        );

        try {
            $result = DB::transaction(function () use ($event): PaymentWebhookEvent {
                $event = PaymentWebhookEvent::query()
                    ->whereKey($event->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($event->status === PaymentWebhookEventStatus::Processed) {
                    return $event;
                }

                $this->dispatch($event);

                $event->update([
                    'status' => PaymentWebhookEventStatus::Processed,
                    'processed_at' => now(),
                ]);

                return $event;
            });

            return $result->fresh();
        } catch (Throwable $exception) {
            /*
            * La transacción que contiene el procesamiento financiero ya
            * ha sido revertida aquí. Guardamos "failed" fuera de ella para
            * que el evento no desaparezca con el rollback.
            */
            PaymentWebhookEvent::query()
                ->whereKey($event->id)
                ->update([
                    'status' => PaymentWebhookEventStatus::Failed,
                    'processed_at' => null,
                ]);

            throw $exception;
        }
    }

    private function record(
        string $provider,
        string $eventId,
        string $eventType,
        array $payload,
    ): PaymentWebhookEvent {
        try {
            return PaymentWebhookEvent::query()->create([
                'provider' => $provider,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'payload' => $payload,
                'status' => PaymentWebhookEventStatus::Pending,
                'processed_at' => null,
            ]);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) !== '23000') {
                throw $exception;
            }

            $existingEvent = PaymentWebhookEvent::query()
                ->where('provider', $provider)
                ->where('event_id', $eventId)
                ->first();

            if ($existingEvent === null) {
                throw $exception;
            }

            return $existingEvent;
        }
    }

    private function dispatch(
        PaymentWebhookEvent $event,
    ): void {
        match ($event->event_type) {
            'payment.paid' => $this->processPaymentPaid($event),
            'refund.completed' => $this->processRefundCompleted($event),
            default => throw ValidationException::withMessages([
                'event_type' => 'Unsupported webhook event type.',
            ]),
        };
    }

    private function processPaymentPaid(
        PaymentWebhookEvent $event,
    ): void {
        $paymentId = $this->requiredInteger(
            $event->payload,
            'payment_id',
        );

        $payment = Payment::query()
            ->whereKey($paymentId)
            ->firstOrFail();

        if ($payment->provider !== $event->provider) {
            throw ValidationException::withMessages([
                'provider' => 'The webhook provider does not match the payment provider.',
            ]);
        }

        $this->paymentService->markPaid(
            $payment,
            $this->optionalString(
                $event->payload,
                'provider_payment_id',
            ),
        );
    }

    private function processRefundCompleted(
        PaymentWebhookEvent $event,
    ): void {
        $refundId = $this->requiredInteger(
            $event->payload,
            'refund_id',
        );

        $refund = Refund::query()
            ->whereKey($refundId)
            ->firstOrFail();

        $payment = Payment::query()
            ->whereKey($refund->payment_id)
            ->firstOrFail();

        if ($payment->provider !== $event->provider) {
            throw ValidationException::withMessages([
                'provider' => 'The webhook provider does not match the payment provider.',
            ]);
        }

        $this->refundService->markCompleted(
            $refund,
            $this->optionalString(
                $event->payload,
                'provider_refund_id',
            ),
        );
    }

    private function requiredInteger(
        array $payload,
        string $key,
    ): int {
        $value = $payload[$key] ?? null;

        if (
            ! is_int($value)
            && ! (
                is_string($value)
                && ctype_digit($value)
            )
        ) {
            throw ValidationException::withMessages([
                $key => 'The field is required and must be a positive integer.',
            ]);
        }

        $integer = (int) $value;

        if ($integer <= 0) {
            throw ValidationException::withMessages([
                $key => 'The field must be a positive integer.',
            ]);
        }

        return $integer;
    }

    private function optionalString(
        array $payload,
        string $key,
    ): ?string {
        if (!array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }

        if (!is_string($payload[$key])) {
            throw ValidationException::withMessages([
                $key => 'The field must be a string.',
            ]);
        }

        return $payload[$key];
    }
}