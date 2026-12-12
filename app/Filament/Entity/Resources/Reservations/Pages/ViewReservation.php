<?php

namespace App\Filament\Entity\Resources\Reservations\Pages;

use App\Filament\Entity\Resources\Reservations\ReservationResource;
use Filament\Resources\Pages\ViewRecord;

class ViewReservation extends ViewRecord
{
    protected static string $resource = ReservationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}