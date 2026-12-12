<?php

namespace App\Filament\Platform\Resources\PreEntities\Pages;

use App\Filament\Platform\Resources\PreEntities\PreEntityResource;
use Filament\Resources\Pages\ListRecords;

class ListPreEntities extends ListRecords
{
    protected static string $resource = PreEntityResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
