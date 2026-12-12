<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\SessionSeatStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReservationItemSeat;
use App\Models\SessionSeat;
use App\Models\SessionTicketType;
use App\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function issueForOrder(Order $order): Collection
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->status !== OrderStatus::Paid) {
                throw ValidationException::withMessages([
                    'order' => 'Only paid orders can issue tickets.',
                ]);
            }

            $order->loadMissing('user');

            $orderItems = OrderItem::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->get();

            $tickets = collect();

            foreach ($orderItems as $orderItem) {
                $tickets = $tickets->merge(
                    $this->issueForOrderItem(
                        $order,
                        $orderItem,
                    ),
                );
            }

            return $tickets->values();
        });
    }

    private function issueForOrderItem(
        Order $order,
        OrderItem $orderItem,
    ): Collection {
        if ($orderItem->session_ticket_type_id === null) {
            throw ValidationException::withMessages([
                'order_item' => 'The order item does not have a session ticket type.',
            ]);
        }

        $sessionTicketType = SessionTicketType::query()
            ->with([
                'activitySession',
                'ticketType',
            ])
            ->whereKey($orderItem->session_ticket_type_id)
            ->lockForUpdate()
            ->firstOrFail();

        if (
            $sessionTicketType->ticketType === null
            || (int) $sessionTicketType->ticketType->entity_id
                !== (int) $order->entity_id
        ) {
            throw ValidationException::withMessages([
                'order_item' => 'The ticket type does not belong to the order entity.',
            ]);
        }

        $activitySession = $sessionTicketType->activitySession;

        if ($activitySession === null) {
            throw ValidationException::withMessages([
                'order_item' => 'The session does not exist.',
            ]);
        }

        if ($activitySession->activity_id === null) {
            throw ValidationException::withMessages([
                'order_item' => 'The session does not have an activity.',
            ]);
        }

        $existingTickets = Ticket::query()
            ->where('order_item_id', $orderItem->id)
            ->lockForUpdate()
            ->orderBy('id')
            ->get();

        $quantity = (int) $orderItem->quantity;

        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'order_item' => 'The order item quantity must be greater than zero.',
            ]);
        }

        if ($existingTickets->count() > $quantity) {
            throw ValidationException::withMessages([
                'order_item' => 'The order item already has more tickets than its quantity.',
            ]);
        }

        $seatIds = $this->seatIdsForOrderItem($orderItem);

        if (
            $seatIds->isNotEmpty()
            && $seatIds->count() !== $quantity
        ) {
            throw ValidationException::withMessages([
                'order_item' => 'The number of reserved seats does not match the ticket quantity.',
            ]);
        }

        $existingSeatIds = $existingTickets
            ->pluck('session_seat_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values();

        if (
            $existingSeatIds->isNotEmpty()
            && $existingSeatIds->count() !== $existingTickets->count()
        ) {
            throw ValidationException::withMessages([
                'order_item' => 'Seated and non-seated tickets cannot be mixed for the same order item.',
            ]);
        }

        if (
            $existingSeatIds->isNotEmpty()
            && (
                $seatIds->isEmpty()
                || $existingSeatIds->diff($seatIds)->isNotEmpty()
            )
        ) {
            throw ValidationException::withMessages([
                'order_item' => 'Existing ticket seats do not match the reserved seats.',
            ]);
        }

        $ticketsToCreate = $quantity - $existingTickets->count();

        if ($ticketsToCreate === 0) {
            return $existingTickets;
        }

        $availableSeatIds = $seatIds
            ->reject(
                fn (int $seatId) => $existingSeatIds->contains($seatId),
            )
            ->values();

        if (
            $availableSeatIds->isNotEmpty()
            && $availableSeatIds->count() !== $ticketsToCreate
        ) {
            throw ValidationException::withMessages([
                'order_item' => 'The available seats do not match the tickets to issue.',
            ]);
        }

        $lockedSeats = collect();

        if ($availableSeatIds->isNotEmpty()) {
            $lockedSeats = SessionSeat::query()
                ->whereIn('id', $availableSeatIds->all())
                ->where('activity_session_id', $activitySession->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($lockedSeats->count() !== $availableSeatIds->count()) {
                throw ValidationException::withMessages([
                    'order_item' => 'One or more seats no longer exist in this session.',
                ]);
            }

            foreach ($lockedSeats as $seat) {
                if (
                    $seat->session_ticket_type_id !== null
                    && (int) $seat->session_ticket_type_id
                        !== (int) $sessionTicketType->id
                ) {
                    throw ValidationException::withMessages([
                        'order_item' => 'One or more seats do not belong to this ticket type.',
                    ]);
                }

                if ($seat->status !== SessionSeatStatus::Reserved) {
                    throw ValidationException::withMessages([
                        'order_item' => 'One or more seats are not reserved.',
                    ]);
                }
            }
        }

        for ($index = 0; $index < $ticketsToCreate; $index++) {
            $seatId = $availableSeatIds->get($index);

            Ticket::query()->create([
                'entity_id' => $order->entity_id,
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'order_item_id' => $orderItem->id,
                'activity_id' => $activitySession->activity_id,
                'activity_session_id' => $activitySession->id,
                'session_ticket_type_id' => $sessionTicketType->id,
                'session_seat_id' => $seatId,
                'uuid' => (string) Str::uuid(),
                'code' => $this->generateUniqueCode(),
                'validation_token' => $this->generateUniqueValidationToken(),
                'status' => 'issued',
                'holder_name' => null,
                'holder_email' => null,
                'holder_phone' => null,
                'issued_at' => now(),
                'used_at' => null,
                'cancelled_at' => null,
                'refunded_at' => null,
            ]);

            if ($seatId !== null) {
                $lockedSeats
                    ->get((int) $seatId)
                    ->update([
                        'status' => SessionSeatStatus::Sold,
                    ]);
            }
        }

        return Ticket::query()
            ->where('order_item_id', $orderItem->id)
            ->orderBy('id')
            ->get();
    }

    private function seatIdsForOrderItem(
        OrderItem $orderItem,
    ): Collection {
        if ($orderItem->reservation_item_id === null) {
            return collect();
        }

        return ReservationItemSeat::query()
            ->where('reservation_item_id', $orderItem->reservation_item_id)
            ->orderBy('id')
            ->pluck('session_seat_id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'TCK-' . strtoupper(Str::random(14));
        } while (
            Ticket::query()
                ->where('code', $code)
                ->exists()
        );

        return $code;
    }

    private function generateUniqueValidationToken(): string
    {
        do {
            $token = Str::random(64);
        } while (
            Ticket::query()
                ->where('validation_token', $token)
                ->exists()
        );

        return $token;
    }
}
