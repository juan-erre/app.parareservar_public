<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\Entity;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Enums\TicketRefundRequestStatus;
use App\Enums\TicketStatus;
use App\Models\TicketRefundRequest;
use App\Notifications\TicketRefundRequestCompleted;

class RefundService
{
    public function createPending(
        Entity $entity,
        Order $order,
        Payment $payment,
        array $data,
    ): Refund {
        return DB::transaction(function () use (
            $entity,
            $order,
            $payment,
            $data,
        ) {

            $order = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $payment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureConsistency(
                $entity,
                $order,
                $payment,
            );

            if (! in_array($payment->status, [
                PaymentStatus::Paid,
                PaymentStatus::PartiallyRefunded,
            ], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Only paid or partially refunded payments can be refunded.',
                ]);
            }

            if (! in_array($order->status, [
                OrderStatus::Paid,
                OrderStatus::PartiallyRefunded,
            ], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Only paid or partially refunded orders can be refunded.',
                ]);
            }

            $amount = round((float) $data['amount'], 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'The refund amount must be greater than zero.',
                ]);
            }

            $reservedRefundAmount = (float) Refund::query()
                ->where('payment_id', $payment->id)
                ->whereIn('status', [
                    RefundStatus::Pending->value,
                    RefundStatus::Completed->value,
                ])
                ->sum('amount');

            $remainingAmount = round(
                (float) $payment->amount - $reservedRefundAmount,
                2,
            );

            if ($amount > $remainingAmount) {
                throw ValidationException::withMessages([
                    'amount' => 'The refund amount exceeds the remaining refundable amount.',
                ]);
            }

            return Refund::create([
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'provider_refund_id' => null,
                'amount' => $amount,
                'reason' => $data['reason'] ?? null,
                'status' => RefundStatus::Pending,
                'metadata' => $data['metadata'] ?? null,
                'completed_at' => null,
            ]);
        });
    }

    public function markCompleted(
        Refund $refund,
        ?string $providerRefundId = null,
    ): Refund {
        return DB::transaction(function () use (
            $refund,
            $providerRefundId,
        ) {
            $refund = Refund::query()
                ->whereKey($refund->id)
                ->firstOrFail();

            $order = Order::query()
                ->whereKey($refund->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $payment = Payment::query()
                ->whereKey($refund->payment_id)
                ->lockForUpdate()
                ->firstOrFail();

            $refund = Refund::query()
                ->whereKey($refund->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($refund->status !== RefundStatus::Pending) {
                throw ValidationException::withMessages([
                    'refund' => 'Only pending refunds can be completed.',
                ]);
            }

            if (! in_array($payment->status, [
                PaymentStatus::Paid,
                PaymentStatus::PartiallyRefunded,
            ], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Only refunds for paid or partially refunded payments can be completed.',
                ]);
            }

            if ($payment->order_id !== $order->id) {
                throw ValidationException::withMessages([
                    'refund' => 'The refund does not belong to the payment order.',
                ]);
            }

            $completedAmount = (float) Refund::query()
                ->where('payment_id', $payment->id)
                ->where('status', RefundStatus::Completed->value)
                ->sum('amount');

            $remainingAmount = round(
                (float) $payment->amount - $completedAmount,
                2,
            );

            $refundAmount = round((float) $refund->amount, 2);

            if ($refundAmount > $remainingAmount) {
                throw ValidationException::withMessages([
                    'refund' => 'The refund amount exceeds the remaining refundable amount.',
                ]);
            }

            $refund->update([
                'provider_refund_id' => $providerRefundId,
                'status' => RefundStatus::Completed,
                'completed_at' => now(),
            ]);

            $this->synchronizePaymentAndOrderStatuses(
                $order,
                $payment,
            );

            $this->completeTicketRefundRequest($refund);

            return $refund->fresh();
        });
    }

    public function markFailed(Refund $refund): Refund
    {
        return DB::transaction(function () use ($refund) {
            $refund = Refund::query()
                ->whereKey($refund->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($refund->status !== RefundStatus::Pending) {
                throw ValidationException::withMessages([
                    'refund' => 'Only pending refunds can be marked as failed.',
                ]);
            }

            $refund->update([
                'status' => RefundStatus::Failed,
            ]);

            $this->resetTicketRefundRequest($refund);

            return $refund->fresh();
        });
    }

    public function cancel(Refund $refund): Refund
    {
        return DB::transaction(function () use ($refund) {
            $refund = Refund::query()
                ->whereKey($refund->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($refund->status !== RefundStatus::Pending) {
                throw ValidationException::withMessages([
                    'refund' => 'Only pending refunds can be cancelled.',
                ]);
            }

            $refund->update([
                'status' => RefundStatus::Cancelled,
            ]);

            $this->resetTicketRefundRequest($refund);

            return $refund->fresh();
        });
    }

    private function ensureConsistency(
        Entity $entity,
        Order $order,
        Payment $payment,
    ): void {
        if (
            $order->entity_id !== $entity->id
            || $payment->order_id !== $order->id
        ) {
            abort(404);
        }
    }

    private function completeTicketRefundRequest(
        Refund $refund,
    ): void {
        $requestId = $refund->metadata['ticket_refund_request_id'] ?? null;

        if ($requestId === null) {
            return;
        }

        $refundRequest = TicketRefundRequest::query()
            ->with([
                'user',
                'ticket.orderItem',
            ])
            ->lockForUpdate()
            ->find($requestId);

        if ($refundRequest === null) {
            return;
        }

        if ($refundRequest->refund_id !== $refund->id) {
            return;
        }

        $refundRequest->update([
            'status' => \App\Enums\TicketRefundRequestStatus::Completed,
            'completed_at' => now(),
        ]);

        /*
        * Solo marcamos el ticket como refunded cuando la suma de
        * reembolsos completados alcanza el PVP de la entrada.
        *
        * Esto permite que un reembolso parcial no destruya el ticket
        * y evita involucrar platform_commission.
        */
        $completedRefundIds = \App\Models\TicketRefundRequest::query()
            ->where('ticket_id', $refundRequest->ticket_id)
            ->where(
                'status',
                \App\Enums\TicketRefundRequestStatus::Completed->value,
            )
            ->whereNotNull('refund_id')
            ->pluck('refund_id');

        $completedAmount = (float) \App\Models\Refund::query()
            ->whereIn('id', $completedRefundIds)
            ->sum('amount');

        $ticketPvp = (float) $refundRequest
            ->ticket
            ->orderItem
            ->unit_price;

        if ($completedAmount >= $ticketPvp) {
            $refundRequest->ticket->update([
                'status' => TicketStatus::Refunded,
                'refunded_at' => now(),
            ]);
        }

        app(SafeNotificationSender::class)->sendTo(
            $refundRequest->user,
            new TicketRefundRequestCompleted(
                refundRequestId: $refundRequest->id,
                ticketId: $refundRequest->ticket_id,
                refundId: $refund->id,
                amount: (string) $refund->amount,
            ),
            'ticket_refund_request.completed',
            [
                'ticket_refund_request_id' => $refundRequest->id,
                'ticket_id' => $refundRequest->ticket_id,
                'refund_id' => $refund->id,
            ],
        );
    }

    private function resetTicketRefundRequest(
        Refund $refund,
    ): void {
        $requestId = $refund->metadata['ticket_refund_request_id'] ?? null;

        if ($requestId === null) {
            return;
        }

        $refundRequest = TicketRefundRequest::query()
            ->lockForUpdate()
            ->find($requestId);

        if ($refundRequest === null) {
            return;
        }

        if ((int) $refundRequest->refund_id !== (int) $refund->id) {
            return;
        }

        $refundRequest->update([
            'status' => TicketRefundRequestStatus::Pending,
            'refund_id' => null,
            'approved_amount' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);
    }

    private function synchronizePaymentAndOrderStatuses(
        Order $order,
        Payment $payment,
    ): void {
        $paymentRefundedAmount = round(
            (float) Refund::query()
                ->where('payment_id', $payment->id)
                ->where('status', RefundStatus::Completed->value)
                ->sum('amount'),
            2,
        );

        $paymentAmount = round((float) $payment->amount, 2);

        if ($paymentRefundedAmount >= $paymentAmount) {
            $paymentStatus = PaymentStatus::Refunded;
        } elseif ($paymentRefundedAmount > 0) {
            $paymentStatus = PaymentStatus::PartiallyRefunded;
        } else {
            $paymentStatus = PaymentStatus::Paid;
        }

        $payment->update([
            'status' => $paymentStatus,
        ]);

        $totalPaidAmount = round(
            (float) Payment::query()
                ->where('order_id', $order->id)
                ->whereIn('status', [
                    PaymentStatus::Paid->value,
                    PaymentStatus::PartiallyRefunded->value,
                    PaymentStatus::Refunded->value,
                ])
                ->sum('amount'),
            2,
        );

        $totalRefundedAmount = round(
            (float) Refund::query()
                ->where('order_id', $order->id)
                ->where('status', RefundStatus::Completed->value)
                ->sum('amount'),
            2,
        );

        if ($totalPaidAmount <= 0) {
            return;
        }

        if ($totalRefundedAmount >= $totalPaidAmount) {
            $orderStatus = OrderStatus::Refunded;
        } elseif ($totalRefundedAmount > 0) {
            $orderStatus = OrderStatus::PartiallyRefunded;
        } else {
            $orderStatus = OrderStatus::Paid;
        }

        $order->update([
            'status' => $orderStatus,
        ]);
    }
}
