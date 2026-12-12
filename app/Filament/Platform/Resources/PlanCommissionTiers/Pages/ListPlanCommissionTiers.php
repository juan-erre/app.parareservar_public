<?php

namespace App\Filament\Platform\Resources\PlanCommissionTiers\Pages;

use App\Filament\Platform\Resources\PlanCommissionTiers\PlanCommissionTierResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanCommissionTiers extends ListRecords
{
    protected static string $resource = PlanCommissionTierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
