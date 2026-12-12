<?php

namespace App\Filament\Entity\Resources\TicketTypes\Pages;

use App\Filament\Entity\Resources\TicketTypes\TicketTypeResource;
use Filament\Resources\Pages\ListRecords;

class ListTicketTypes extends ListRecords
{
    protected static string $resource = TicketTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
