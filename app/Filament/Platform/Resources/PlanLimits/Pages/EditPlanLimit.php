<?php

namespace App\Filament\Platform\Resources\PlanLimits\Pages;

use App\Filament\Platform\Resources\PlanLimits\PlanLimitResource;
use App\Models\PlanLimit;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanLimit extends EditRecord
{
    protected static string $resource = PlanLimitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\ViewAction::make(),
        ];
    }
}