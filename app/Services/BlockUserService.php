<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserStatus;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BlockUserService
{
    public function __construct(
        private readonly ReservationService $reservationService,
    ) {
    }

    public function execute(User $user): User
    {
        DB::transaction(function () use ($user): void {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            if ($user->status !== UserStatus::Blocked) {
                $user->forceFill([
                    'status' => UserStatus::Blocked,
                ])->save();
            }

            $user->tokens()->delete();

            $pendingReservations = Reservation::query()
                ->where('user_id', $user->id)
                ->where(
                    'status',
                    ReservationStatus::Pending->value,
                )
                ->lockForUpdate()
                ->get();

            foreach ($pendingReservations as $reservation) {
                $hasPendingOrder = $reservation->order()
                    ->where('status', OrderStatus::Pending->value)
                    ->exists();

                if ($hasPendingOrder) {
                    continue;
                }

                $this->reservationService->cancel($reservation);
            }
        });

        return $user->fresh();
    }
}