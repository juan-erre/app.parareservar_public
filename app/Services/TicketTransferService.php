<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Enums\TicketTransferStatus;
use App\Models\Entity;
use App\Models\Ticket;
use App\Models\TicketTransfer;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TicketTransferService
{
    public function createPending(
        Entity $entity,
        Ticket $ticket,
        User $fromUser,
        string $toEmail,
    ): TicketTransfer {
        return DB::transaction(function () use (
            $entity,
            $ticket,
            $fromUser,
            $toEmail,
        ) {
            $ticket = Ticket::query()
                ->with('sessionTicketType.ticketType')
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureTicketConsistency(
                $entity,
                $ticket,
                $fromUser,
            );

            if ($ticket->status !== TicketStatus::Issued) {
                throw ValidationException::withMessages([
                    'ticket' => 'Only issued tickets can be transferred.',
                ]);
            }

            $ticketType = $ticket->sessionTicketType?->ticketType;

            if ($ticketType === null) {
                throw ValidationException::withMessages([
                    'ticket' => 'The ticket type could not be found.',
                ]);
            }

            if (! $ticketType->is_transferable) {
                throw ValidationException::withMessages([
                    'ticket' => 'This ticket is not transferable.',
                ]);
            }

            $pendingExists = TicketTransfer::query()
                ->where('ticket_id', $ticket->id)
                ->where(
                    'status',
                    TicketTransferStatus::Pending->value,
                )
                ->exists();

            if ($pendingExists) {
                throw ValidationException::withMessages([
                    'ticket' => 'This ticket already has a pending transfer.',
                ]);
            }

            $toEmail = mb_strtolower(trim($toEmail));

            if ($toEmail === mb_strtolower($fromUser->email)) {
                throw ValidationException::withMessages([
                    'to_email' => 'The recipient must be different from the current owner.',
                ]);
            }

            $toUser = User::query()
                ->where('email', $toEmail)
                ->first();

            $expiresAt = now()->addHours(
                (int) config(
                    'booking.ticket_transfer_expiry_hours',
                    48,
                ),
            );

            return TicketTransfer::query()->create([
                'ticket_id' => $ticket->id,
                'from_user_id' => $fromUser->id,
                'to_user_id' => $toUser?->id,
                'to_email' => $toEmail,
                'status' => TicketTransferStatus::Pending,
                'token' => Str::random(64),
                'expires_at' => $expiresAt,
                'accepted_at' => null,
            ]);
        });
    }

    public function accept(
        Entity $entity,
        TicketTransfer $transfer,
        User $recipient,
    ): TicketTransfer {
        $result = DB::transaction(function () use (
            $entity,
            $transfer,
            $recipient,
        ) {
            $transfer = TicketTransfer::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $ticket = Ticket::query()
                ->whereKey($transfer->ticket_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureTransferConsistency(
                $entity,
                $transfer,
                $ticket,
            );

            $this->ensurePending($transfer);

            if (
                $transfer->expires_at !== null
                && $transfer->expires_at->isPast()
            ) {
                $transfer->update([
                    'status' => TicketTransferStatus::Expired,
                ]);

                return $transfer->fresh();
            }

            if ($ticket->status !== TicketStatus::Issued) {
                throw ValidationException::withMessages([
                    'ticket' => 'Only issued tickets can be accepted.',
                ]);
            }

            $this->ensureRecipient(
                $transfer,
                $recipient,
            );

            $now = now();

            $ticket->update([
                'user_id' => $recipient->id,
                'holder_name' => $recipient->name,
                'holder_email' => $recipient->email,
            ]);

            $transfer->update([
                'to_user_id' => $recipient->id,
                'status' => TicketTransferStatus::Accepted,
                'accepted_at' => $now,
            ]);

            return $transfer->fresh();
        });

        if ($result->status === TicketTransferStatus::Expired) {
            throw ValidationException::withMessages([
                'transfer' => 'The transfer has expired.',
            ]);
        }

        return $result;
    }

    public function reject(
        Entity $entity,
        TicketTransfer $transfer,
        User $recipient,
    ): TicketTransfer {
        $result = DB::transaction(function () use (
            $entity,
            $transfer,
            $recipient,
        ) {
            $transfer = TicketTransfer::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $ticket = Ticket::query()
                ->whereKey($transfer->ticket_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureTransferConsistency(
                $entity,
                $transfer,
                $ticket,
            );

            $this->ensurePending($transfer);

            if (
                $transfer->expires_at !== null
                && $transfer->expires_at->isPast()
            ) {
                $transfer->update([
                    'status' => TicketTransferStatus::Expired,
                ]);

                return $transfer->fresh();
            }

            $this->ensureRecipient(
                $transfer,
                $recipient,
            );

            $transfer->update([
                'status' => TicketTransferStatus::Rejected,
            ]);

            return $transfer->fresh();
        });

        if ($result->status === TicketTransferStatus::Expired) {
            throw ValidationException::withMessages([
                'transfer' => 'The transfer has expired.',
            ]);
        }

        return $result;
    }

    public function cancel(
        Entity $entity,
        TicketTransfer $transfer,
        User $fromUser,
    ): TicketTransfer {
        $result = DB::transaction(function () use (
            $entity,
            $transfer,
            $fromUser,
        ) {
            $transfer = TicketTransfer::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $ticket = Ticket::query()
                ->whereKey($transfer->ticket_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureTransferConsistency(
                $entity,
                $transfer,
                $ticket,
            );

            $this->ensurePending($transfer);

            if (
                $transfer->expires_at !== null
                && $transfer->expires_at->isPast()
            ) {
                $transfer->update([
                    'status' => TicketTransferStatus::Expired,
                ]);

                return $transfer->fresh();
            }

            if ($transfer->from_user_id !== $fromUser->id) {
                throw new AuthorizationException(
                    'Only the current owner can cancel this transfer.',
                );
            }

            $transfer->update([
                'status' => TicketTransferStatus::Cancelled,
            ]);

            return $transfer->fresh();
        });

        if ($result->status === TicketTransferStatus::Expired) {
            throw ValidationException::withMessages([
                'transfer' => 'The transfer has expired.',
            ]);
        }

        return $result;
    }

    public function expire(TicketTransfer $transfer): bool
    {
        return DB::transaction(function () use ($transfer) {
            $transfer = TicketTransfer::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $transfer->status !== TicketTransferStatus::Pending
                || $transfer->expires_at === null
                || $transfer->expires_at->isFuture()
            ) {
                return false;
            }

            $transfer->update([
                'status' => TicketTransferStatus::Expired,
            ]);

            return true;
        });
    }

    private function ensureTicketConsistency(
        Entity $entity,
        Ticket $ticket,
        User $fromUser,
    ): void {
        if ($ticket->entity_id !== $entity->id) {
            abort(404);
        }

        if ($ticket->user_id !== $fromUser->id) {
            throw new AuthorizationException(
                'Only the ticket owner can transfer this ticket.',
            );
        }
    }

    private function ensureTransferConsistency(
        Entity $entity,
        TicketTransfer $transfer,
        Ticket $ticket,
    ): void {
        if ($ticket->entity_id !== $entity->id) {
            abort(404);
        }
    }

    private function ensurePending(
        TicketTransfer $transfer,
    ): void {
        if ($transfer->status !== TicketTransferStatus::Pending) {
            throw ValidationException::withMessages([
                'transfer' => 'Only pending transfers can be modified.',
            ]);
        }
    }

    private function ensureRecipient(
        TicketTransfer $transfer,
        User $recipient,
    ): void {
        if (
            $transfer->to_user_id !== null
            && $transfer->to_user_id !== $recipient->id
        ) {
            throw new AuthorizationException(
                'You are not the intended recipient of this transfer.',
            );
        }

        if (
            $transfer->to_email !== null
            && mb_strtolower(trim($transfer->to_email))
                !== mb_strtolower(trim($recipient->email))
        ) {
            throw new AuthorizationException(
                'You are not the intended recipient of this transfer.',
            );
        }
    }
}