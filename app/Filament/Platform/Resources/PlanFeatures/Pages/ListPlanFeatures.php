<?php

namespace App\Filament\Platform\Resources\PlanFeatures\Pages;

use App\Filament\Platform\Resources\PlanFeatures\PlanFeatureResource;
use Filament\Resources\Pages\ListRecords;

class ListPlanFeatures extends ListRecords
{
    protected static string $resource = PlanFeatureResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

        public function getSubheading(): ?string
    {
        return 'Nota: No aplican ninguna funcionalidad para la V1.0';
    }
}
