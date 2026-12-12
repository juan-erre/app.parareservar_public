<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Enums\TicketValidationResult;
use App\Models\Entity;
use App\Models\Ticket;
use App\Models\TicketValidation;
use App\Models\TicketValidationDevice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\ActivitySession;

class TicketValidationService
{
    public function validate(
        Entity $entity,
        string $validationToken,
        TicketValidationDevice $validationDevice,
        ?User $validatedBy = null,
        ?array $deviceInfo = null,
        ?string $ipAddress = null,
        ?array $metadata = null,
        ?ActivitySession $expectedSession = null,
    ): TicketValidation {
        return DB::transaction(function () use (
            $entity,
            $validationToken,
            $validationDevice,
            $validatedBy,
            $deviceInfo,
            $ipAddress,
            $metadata,
            $expectedSession,
        ) {
            $device = TicketValidationDevice::query()
                ->whereKey($validationDevice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($device->entity_id !== $entity->id) {
                abort(404);
            }

            if ($device->status->value !== 'active') {
                throw ValidationException::withMessages([
                    'validation_device' => 'The validation device is inactive.',
                ]);
            }

            $ticket = Ticket::query()
                ->where('validation_token', $validationToken)
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                throw ValidationException::withMessages([
                    'validation_token' => 'The ticket was not found.',
                ]);
            }

            if ($ticket->entity_id !== $entity->id) {
                abort(404);
            }

            if (
                $expectedSession !== null
                && $expectedSession->activity_id !== $ticket->activity->id
            ) {
                abort(404);
            }

            $result = null;

            if (
                $expectedSession !== null
                && $ticket->activity_session_id !== $expectedSession->id
            ) {
                $result = TicketValidationResult::WrongSession;
            } else {
                $result = match ($ticket->status) {
                    TicketStatus::Issued => TicketValidationResult::Valid,
                    TicketStatus::Used => TicketValidationResult::AlreadyUsed,
                    TicketStatus::Cancelled => TicketValidationResult::Cancelled,
                    TicketStatus::Refunded => TicketValidationResult::Refunded,
                    TicketStatus::Expired => TicketValidationResult::Expired,
                };
            }

            $now = now();

            if ($result === TicketValidationResult::Valid) {
                $ticket->update([
                    'status' => TicketStatus::Used,
                    'used_at' => $now,
                ]);
            }

            $device->update([
                'last_used_at' => $now,
            ]);

            return TicketValidation::query()->create([
                'ticket_id' => $ticket->id,
                'validation_device_id' => $device->id,
                'validated_by' => $validatedBy?->id,
                'validated_at' => $now,
                'result' => $result,
                'device_info' => $deviceInfo,
                'ip_address' => $ipAddress,
                'metadata' => $metadata,
            ]);
        });
    }
}