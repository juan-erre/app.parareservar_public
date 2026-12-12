<?php

namespace App\Filament\Platform\Resources\GuestBuyers\Pages;

use App\Filament\Platform\Resources\GuestBuyers\GuestBuyerResource;
use Filament\Resources\Pages\ListRecords;

class ListGuestBuyers extends ListRecords
{
    protected static string $resource = GuestBuyerResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}