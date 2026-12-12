<?php

namespace App\Filament\Platform\Resources\PlanLimits\Pages;

use App\Filament\Platform\Resources\PlanLimits\PlanLimitResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPlanLimit extends ViewRecord
{
    protected static string $resource = PlanLimitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
