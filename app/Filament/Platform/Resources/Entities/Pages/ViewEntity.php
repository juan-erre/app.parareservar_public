<?php

namespace App\Filament\Platform\Resources\Entities\Pages;

use App\Filament\Platform\Resources\Entities\EntityResource;
use App\Filament\Platform\Widgets\SubscriptionPaymentCalendar;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEntity extends ViewRecord
{
    protected static string $resource = EntityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            SubscriptionPaymentCalendar::make([
                'entityId' => $this->getRecord()->getKey(),
            ]),
        ];
    }
}
