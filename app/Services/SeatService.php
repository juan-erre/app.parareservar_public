<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Models\Seat;
use App\Models\VenueSection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SeatService
{
    public function paginate(
        VenueSection $section,
    ): LengthAwarePaginator {
        return $section
            ->seats()
            ->orderBy('row')
            ->orderBy('number')
            ->paginate();
    }

    public function create(
        VenueSection $section,
        array $data,
    ): Seat {
        return DB::transaction(function () use ($section, $data) {
            return $section->seats()->create([
                'row' => $data['row'] ?? null,
                'number' => $data['number'],
                'label' => $data['label'] ?? null,
                'position_x' => $data['position_x'] ?? null,
                'position_y' => $data['position_y'] ?? null,
                'status' => ActiveStatus::Active,
            ]);
        });
    }

    public function update(
        Seat $seat,
        array $data,
    ): Seat {
        return DB::transaction(function () use ($seat, $data) {
            $seat = Seat::query()
                ->lockForUpdate()
                ->findOrFail($seat->id);

            $seat->update($data);

            return $seat->refresh();
        });
    }

    public function delete(Seat $seat): void
    {
        DB::transaction(function () use ($seat) {
            $seat = Seat::query()
                ->lockForUpdate()
                ->findOrFail($seat->id);

            $hasSessionConfiguration = $seat
                ->sessionSeats()
                ->exists();

            if ($hasSessionConfiguration) {
                throw ValidationException::withMessages([
                    'seat' => 'A seat assigned to a session cannot be deleted.',
                ]);
            }

            $seat->delete();
        });
    }
}