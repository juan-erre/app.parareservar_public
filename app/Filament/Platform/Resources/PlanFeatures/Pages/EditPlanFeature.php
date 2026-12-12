<?php

namespace App\Filament\Platform\Resources\PlanFeatures\Pages;

use App\Filament\Platform\Resources\PlanFeatures\PlanFeatureResource;
use App\Models\PlanFeature;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanFeature extends EditRecord
{
    protected static string $resource = PlanFeatureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),

            DeleteAction::make()
                ->using(function (PlanFeature $record): bool {
                    $record->delete();

                    return true;
                }),
        ];
    }
}