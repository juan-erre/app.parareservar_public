<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Models\ActivitySession;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SessionCapacityService
{
    public function getCommittedQuantity(ActivitySession $session): int
    {
        $now = now();

        return (int) DB::table('reservation_items')
            ->join(
                'reservations',
                'reservations.id',
                '=',
                'reservation_items.reservation_id',
            )
            ->where('reservations.activity_session_id', $session->id)
            ->where(function (Builder $query) use ($now): void {
                $query
                    ->where(
                        'reservations.status',
                        ReservationStatus::Confirmed->value,
                    )
                    ->orWhere(function (Builder $query) use ($now): void {
                        $query
                            ->where(
                                'reservations.status',
                                ReservationStatus::Pending->value,
                            )
                            ->where(function (Builder $query) use ($now): void {
                                $query
                                    ->where('reservations.expires_at', '>', $now)
                                    ->orWhereExists(function (Builder $query): void {
                                        $query
                                            ->selectRaw('1')
                                            ->from('orders')
                                            ->whereColumn(
                                                'orders.reservation_id',
                                                'reservations.id',
                                            )
                                            ->where(
                                                'orders.status',
                                                OrderStatus::Pending->value,
                                            );
                                    });
                            });
                    });
            })
            ->sum('reservation_items.quantity');
    }

    public function validateGlobalCapacity(
        ActivitySession $session,
        ?int $capacity,
    ): void {
        if ($capacity === null) {
            return;
        }

        if ($capacity < 1) {
            throw ValidationException::withMessages([
                'capacity' => 'El aforo debe ser mayor que cero.',
            ]);
        }

        $committed = $this->getCommittedQuantity($session);

        if ($capacity < $committed) {
            throw ValidationException::withMessages([
                'capacity' => [
                    "El aforo no puede ser inferior a las {$committed} unidades comprometidas.",
                ],
            ]);
        }
    }

    public function validateTicketTypeCapacities(
        ActivitySession $session,
        ?int $globalCapacity,
    ): void {
        if ($globalCapacity === null) {
            return;
        }

        $query = $session->sessionTicketTypes()
            ->where('status', ActiveStatus::Active->value);

        if ((clone $query)->whereNull('capacity')->exists()) {
            throw ValidationException::withMessages([
                'capacity' => [
                    'No se puede establecer un aforo global mientras haya tipos de entrada activos sin capacidad individual.',
                ],
            ]);
        }

        $configuredCapacity = (int) (clone $query)->sum('capacity');

        if ($configuredCapacity > $globalCapacity) {
            throw ValidationException::withMessages([
                'capacity' => [
                    "La suma de las capacidades de los tipos de entrada ({$configuredCapacity}) supera el aforo global ({$globalCapacity}).",
                ],
            ]);
        }
    }

    public function validateNewTicketTypeCapacity(
        ActivitySession $session,
        ?int $globalCapacity,
        ?int $proposedCapacity,
        ?int $excludedTicketTypeId = null,
    ): void {
        if (
            $proposedCapacity !== null
            && $proposedCapacity < 1
        ) {
            throw ValidationException::withMessages([
                'capacity' => [
                    'La capacidad individual debe ser mayor que cero.',
                ],
            ]);
        }

        if ($globalCapacity === null) {
            return;
        }

        if ($proposedCapacity === null) {
            throw ValidationException::withMessages([
                'capacity' => [
                    'El tipo de entrada debe tener una capacidad individual cuando la sesión tiene aforo global.',
                ],
            ]);
        }

        $query = $session->sessionTicketTypes()
            ->where('status', ActiveStatus::Active->value);

        if ($excludedTicketTypeId !== null) {
            $query->where('id', '!=', $excludedTicketTypeId);
        }

        if ((clone $query)->whereNull('capacity')->exists()) {
            throw ValidationException::withMessages([
                'capacity' => [
                    'Hay otros tipos de entrada activos sin capacidad individual configurada.',
                ],
            ]);
        }

        $configuredCapacity = (int) (clone $query)->sum('capacity')
            + $proposedCapacity;

        if ($configuredCapacity > $globalCapacity) {
            throw ValidationException::withMessages([
                'capacity' => [
                    "La suma de las capacidades de los tipos de entrada ({$configuredCapacity}) supera el aforo global ({$globalCapacity}).",
                ],
            ]);
        }
    }

    public function getCommittedQuantityForTicketType(
        int $sessionTicketTypeId,
    ): int {
        $now = now();

        return (int) DB::table('reservation_items')
            ->join(
                'reservations',
                'reservations.id',
                '=',
                'reservation_items.reservation_id',
            )
            ->where(
                'reservation_items.session_ticket_type_id',
                $sessionTicketTypeId,
            )
            ->where(function (Builder $query) use ($now): void {
                $query
                    ->where(
                        'reservations.status',
                        ReservationStatus::Confirmed->value,
                    )
                    ->orWhere(function (Builder $query) use ($now): void {
                        $query
                            ->where(
                                'reservations.status',
                                ReservationStatus::Pending->value,
                            )
                            ->where(function (Builder $query) use ($now): void {
                                $query
                                    ->where('reservations.expires_at', '>', $now)
                                    ->orWhereExists(function (Builder $query): void {
                                        $query
                                            ->selectRaw('1')
                                            ->from('orders')
                                            ->whereColumn(
                                                'orders.reservation_id',
                                                'reservations.id',
                                            )
                                            ->where(
                                                'orders.status',
                                                OrderStatus::Pending->value,
                                            );
                                    });
                            });
                    });
            })
            ->sum('reservation_items.quantity');
    }

    public function validateTicketTypeCapacity(
        int $sessionTicketTypeId,
        ?int $capacity,
    ): void {
        if ($capacity === null) {
            return;
        }

        if ($capacity < 1) {
            throw ValidationException::withMessages([
                'capacity' => [
                    'La capacidad individual debe ser mayor que cero.',
                ],
            ]);
        }

        $committed = $this->getCommittedQuantityForTicketType(
            $sessionTicketTypeId,
        );

        if ($capacity < $committed) {
            throw ValidationException::withMessages([
                'capacity' => [
                    "La capacidad no puede ser inferior a las {$committed} unidades comprometidas para este tipo de entrada.",
                ],
            ]);
        }
    }

    public function validateCapacityValue(?int $capacity): void
    {
        if ($capacity !== null && $capacity < 1) {
            throw ValidationException::withMessages([
                'capacity' => [
                    'El aforo debe ser mayor que cero.',
                ],
            ]);
        }
    }
}
