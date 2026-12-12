<?php

namespace App\Filament\Platform\Resources\PlanCommissionTiers\Pages;

use App\Filament\Platform\Resources\PlanCommissionTiers\PlanCommissionTierResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPlanCommissionTier extends ViewRecord
{
    protected static string $resource = PlanCommissionTierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
