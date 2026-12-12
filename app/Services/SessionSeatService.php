<?php

namespace App\Services;

use App\Enums\SessionSeatStatus;
use App\Models\ActivitySession;
use App\Models\Seat;
use App\Models\SessionSeat;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SessionSeatService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function create(
        ActivitySession $session,
        array $data,
    ): SessionSeat {
        $this->ensureSessionBelongsToTenant($session);

        return DB::transaction(function () use ($session, $data) {
            $this->ensureSeatBelongsToSessionVenue(
                $session,
                (int) $data['seat_id'],
            );

            $this->ensureSessionTicketTypeBelongsToSession(
                $session,
                $data['session_ticket_type_id'] ?? null,
            );

            $exists = SessionSeat::query()
                ->where('activity_session_id', $session->id)
                ->where('seat_id', $data['seat_id'])
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'seat_id' => 'This seat is already configured for this session.',
                ]);
            }

            return SessionSeat::create([
                'activity_session_id' => $session->id,
                'seat_id' => $data['seat_id'],
                'session_ticket_type_id' =>
                    $data['session_ticket_type_id'] ?? null,
                'status' =>
                    $data['status']
                    ?? SessionSeatStatus::Available,
            ])->load([
                'seat',
                'sessionTicketType',
            ]);
        });
    }

    public function update(
        SessionSeat $sessionSeat,
        array $data,
    ): SessionSeat {
        $this->ensureSessionSeatBelongsToTenant($sessionSeat);

        return DB::transaction(function () use (
            $sessionSeat,
            $data,
        ) {
            if (
                array_key_exists(
                    'session_ticket_type_id',
                    $data,
                )
            ) {
                $this->ensureSessionTicketTypeBelongsToSession(
                    $sessionSeat->activitySession,
                    $data['session_ticket_type_id'],
                );
            }

            $sessionSeat->update($data);

            return $sessionSeat->fresh([
                'seat',
                'sessionTicketType',
            ]);
        });
    }

    public function delete(SessionSeat $sessionSeat): void
    {
        $this->ensureSessionSeatBelongsToTenant($sessionSeat);

        if (
            in_array(
                $sessionSeat->status,
                [
                    SessionSeatStatus::Reserved,
                    SessionSeatStatus::Sold,
                ],
                true,
            )
        ) {
            throw ValidationException::withMessages([
                'status' => 'A reserved or sold seat cannot be removed.',
            ]);
        }

        DB::transaction(function () use ($sessionSeat) {
            $sessionSeat->delete();
        });
    }

    private function ensureSessionBelongsToTenant(
        ActivitySession $session,
    ): void {
        if (
            $session->activity?->entity_id
            !== $this->tenantContext->id()
        ) {
            abort(404);
        }
    }

    private function ensureSessionSeatBelongsToTenant(
        SessionSeat $sessionSeat,
    ): void {
        if (
            $sessionSeat->activitySession?->activity?->entity_id
            !== $this->tenantContext->id()
        ) {
            abort(404);
        }
    }

    private function ensureSeatBelongsToSessionVenue(
        ActivitySession $session,
        int $seatId,
    ): void {
        if ($session->venue_id === null) {
            throw ValidationException::withMessages([
                'seat_id' => 'A session must have a venue before seats can be assigned.',
            ]);
        }

        $valid = Seat::query()
            ->whereKey($seatId)
            ->whereIn(
                'venue_section_id',
                function ($query) use ($session) {
                    $query
                        ->select('id')
                        ->from('venue_sections')
                        ->where('venue_id', $session->venue_id);
                },
            )
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'seat_id' => 'The seat does not belong to the session venue.',
            ]);
        }
    }

    private function ensureSessionTicketTypeBelongsToSession(
        ActivitySession $session,
        ?int $sessionTicketTypeId,
    ): void {
        if ($sessionTicketTypeId === null) {
            return;
        }

        $valid = $session
            ->sessionTicketTypes()
            ->whereKey($sessionTicketTypeId)
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'session_ticket_type_id' =>
                    'The ticket type is not configured for this session.',
            ]);
        }
    }
}