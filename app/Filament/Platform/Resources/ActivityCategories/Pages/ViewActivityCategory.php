<?php

namespace App\Filament\Platform\Resources\ActivityCategories\Pages;

use App\Filament\Platform\Resources\ActivityCategories\ActivityCategoryResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewActivityCategory extends ViewRecord
{
    protected static string $resource = ActivityCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
