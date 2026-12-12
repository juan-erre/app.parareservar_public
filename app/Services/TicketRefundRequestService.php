<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\TicketRefundRequestStatus;
use App\Enums\TicketStatus;
use App\Models\Entity;
use App\Models\EntitySetting;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Ticket;
use App\Models\TicketRefundRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Notifications\TicketRefundRequestApproved;
use App\Notifications\TicketRefundRequestRejected;

class TicketRefundRequestService
{
    private const ENABLED_SETTING = 'ticket_refunds_enabled';

    private const PERCENTAGE_SETTING = 'ticket_refund_percentage';

    public function create(
        Entity $entity,
        Ticket $ticket,
        User $user,
        array $data,
    ): TicketRefundRequest {
        if (
            (int) $ticket->entity_id !== (int) $entity->id
            || (int) $ticket->user_id !== (int) $user->id
        ) {
            abort(404);
        }

        return DB::transaction(function () use (
            $entity,
            $ticket,
            $user,
            $data,
        ) {
            $ticket = Ticket::query()
                ->with('orderItem')
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Revalidar después de adquirir el bloqueo:
            // el propietario o la entidad pueden haber cambiado.
            if (
                (int) $ticket->entity_id !== (int) $entity->id
                || (int) $ticket->user_id !== (int) $user->id
            ) {
                abort(404);
            }

            if (! $this->refundsEnabled($entity)) {
                throw ValidationException::withMessages([
                    'ticket' => 'Ticket refunds are not enabled for this entity.',
                ]);
            }

            if (
                $ticket->status === TicketStatus::Cancelled
                || $ticket->status === TicketStatus::Refunded
            ) {
                throw ValidationException::withMessages([
                    'ticket' => 'This ticket cannot receive a refund request.',
                ]);
            }

            $existingRequest = TicketRefundRequest::query()
                ->where('ticket_id', $ticket->id)
                ->whereIn('status', [
                    TicketRefundRequestStatus::Pending->value,
                    TicketRefundRequestStatus::Approved->value,
                ])
                ->exists();

            if ($existingRequest) {
                throw ValidationException::withMessages([
                    'ticket' => 'This ticket already has an active refund request.',
                ]);
            }

            $percentage = $this->refundPercentage($entity);

            $unitPvp = round(
                (float) $ticket->orderItem->unit_price,
                2,
            );

            // Sumar exclusivamente los reembolsos completados
            // que pertenecen a solicitudes de este ticket.
            $completedRefundAmount = (float) Refund::query()
                ->whereIn(
                    'id',
                    TicketRefundRequest::query()
                        ->where('ticket_id', $ticket->id)
                        ->where(
                            'status',
                            TicketRefundRequestStatus::Completed->value,
                        )
                        ->whereNotNull('refund_id')
                        ->select('refund_id'),
                )
                ->where('status', RefundStatus::Completed->value)
                ->sum('amount');

            $remainingAmount = max(
                0,
                round($unitPvp - $completedRefundAmount, 2),
            );

            $configuredAmount = round(
                $unitPvp * ($percentage / 100),
                2,
            );

            // Nunca permitir que las solicitudes acumuladas
            // superen el precio original del ticket.
            $amount = min(
                $configuredAmount,
                $remainingAmount,
            );

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'ticket' => 'This ticket has already been fully refunded.',
                ]);
            }

            return TicketRefundRequest::create([
                'entity_id' => $entity->id,
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'status' => TicketRefundRequestStatus::Pending,
                'refund_percentage' => $percentage,
                'requested_amount' => $amount,
                'approved_amount' => null,
                'refund_id' => null,
                'reviewed_by' => null,
                'reason' => $data['reason'] ?? null,
                'review_note' => null,
                'reviewed_at' => null,
                'completed_at' => null,
            ]);
        });
    }

    public function approve(
        Entity $entity,
        TicketRefundRequest $refundRequest,
        User $reviewer,
        array $data = [],
    ): TicketRefundRequest {
        return DB::transaction(function () use (
            $entity,
            $refundRequest,
            $reviewer,
            $data,
        ) {
            $request = TicketRefundRequest::query()
                ->with([
                    'user',
                    'ticket.orderItem',
                ])
                ->whereKey($refundRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureBelongsToEntity(
                $entity,
                $request,
            );

            if (
                $request->status
                !== TicketRefundRequestStatus::Pending
            ) {
                throw ValidationException::withMessages([
                    'refund_request' =>
                        'Only pending refund requests can be approved.',
                ]);
            }

            $order = $request->ticket
                ->order()
                ->lockForUpdate()
                ->firstOrFail();

            $payments = Payment::query()
                ->where('order_id', $order->id)
                ->whereIn('status', [
                    PaymentStatus::Paid->value,
                    PaymentStatus::PartiallyRefunded->value,
                ])
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get();

            $amount = round(
                (float) $request->requested_amount,
                2,
            );

            $payment = $payments->first(
                fn (Payment $payment) =>
                    $payment->refundableAmount() >= $amount,
            );

            if ($payment === null) {
                throw ValidationException::withMessages([
                    'refund_request' =>
                        'There is not enough refundable payment balance for this ticket.',
                ]);
            }

            $refundService = app(RefundService::class);

            $refund = $refundService->createPending(
                $entity,
                $order,
                $payment,
                [
                    'amount' => $amount,
                    'reason' => $request->reason,
                    'metadata' => [
                        'ticket_refund_request_id' => $request->id,
                        'ticket_id' => $request->ticket_id,
                    ],
                ],
            );

            $request->update([
                'status' => TicketRefundRequestStatus::Approved,
                'approved_amount' => $amount,
                'refund_id' => $refund->id,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $data['note'] ?? null,
            ]);

            app(SafeNotificationSender::class)->sendTo(
                $request->user,
                new TicketRefundRequestApproved(
                    refundRequestId: $request->id,
                    ticketId: $request->ticket_id,
                    amount: (string) $request->approved_amount,
                    percentage: (string) $request->refund_percentage,
                ),
                'ticket_refund_request.approved',
                [
                    'ticket_refund_request_id' => $request->id,
                    'ticket_id' => $request->ticket_id,
                ],
            );

            return $request->fresh();
        });
    }

    public function reject(
        Entity $entity,
        TicketRefundRequest $refundRequest,
        User $reviewer,
        array $data = [],
    ): TicketRefundRequest {
        return DB::transaction(function () use (
            $entity,
            $refundRequest,
            $reviewer,
            $data,
        ) {
            $request = TicketRefundRequest::query()
                ->with('user')
                ->whereKey($refundRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureBelongsToEntity(
                $entity,
                $request,
            );

            if (
                $request->status
                !== TicketRefundRequestStatus::Pending
            ) {
                throw ValidationException::withMessages([
                    'refund_request' =>
                        'Only pending refund requests can be rejected.',
                ]);
            }

            $request->update([
                'status' => TicketRefundRequestStatus::Rejected,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $data['note'] ?? null,
            ]);

            app(SafeNotificationSender::class)->sendTo(
                $request->user,
                new TicketRefundRequestRejected(
                    refundRequestId: $request->id,
                    ticketId: $request->ticket_id,
                    note: $request->review_note,
                ),
                'ticket_refund_request.rejected',
                [
                    'ticket_refund_request_id' => $request->id,
                    'ticket_id' => $request->ticket_id,
                ],
            );

            return $request->fresh();
        });
    }

    private function refundsEnabled(Entity $entity): bool
    {
        $setting = $this->setting(
            $entity,
            self::ENABLED_SETTING,
        );

        return $setting?->type?->value === 'boolean'
            && $setting->value === '1';
    }

    private function refundPercentage(Entity $entity): float
    {
        $setting = $this->setting(
            $entity,
            self::PERCENTAGE_SETTING,
        );

        if ($setting === null || $setting->value === null) {
            return 100.00;
        }

        $percentage = (float) $setting->value;

        if ($percentage <= 0 || $percentage > 100) {
            throw ValidationException::withMessages([
                'ticket_refund_percentage' =>
                    'The ticket refund percentage must be greater than 0 and less than or equal to 100.',
            ]);
        }

        return round($percentage, 2);
    }

    private function setting(
        Entity $entity,
        string $key,
    ): ?EntitySetting {
        return EntitySetting::query()
            ->where('entity_id', $entity->id)
            ->where('key', $key)
            ->first();
    }

    private function ensureBelongsToEntity(
        Entity $entity,
        TicketRefundRequest $request,
    ): void {
        if ($request->entity_id !== $entity->id) {
            abort(404);
        }
    }
}
