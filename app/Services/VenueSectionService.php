<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Models\Venue;
use App\Models\VenueSection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class VenueSectionService
{
    public function paginate(Venue $venue): LengthAwarePaginator
    {
        return $venue
            ->sections()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate();
    }

    public function create(
        Venue $venue,
        array $data,
    ): VenueSection {
        return DB::transaction(function () use ($venue, $data) {
            return $venue->sections()->create([
                'name' => $data['name'],
                'code' => $data['code'],
                'description' => $data['description'] ?? null,
                'capacity' => $data['capacity'] ?? null,
                'sort_order' => $data['sort_order'] ?? 0,
                'status' => ActiveStatus::Active,
            ]);
        });
    }

    public function update(
        VenueSection $section,
        array $data,
    ): VenueSection {
        return DB::transaction(function () use ($section, $data) {
            $section = VenueSection::query()
                ->lockForUpdate()
                ->findOrFail($section->id);

            $section->update($data);

            return $section->refresh();
        });
    }

    public function delete(VenueSection $section): void
    {
        DB::transaction(function () use ($section) {
            $section = VenueSection::query()
                ->lockForUpdate()
                ->findOrFail($section->id);

            $section->delete();
        });
    }
}