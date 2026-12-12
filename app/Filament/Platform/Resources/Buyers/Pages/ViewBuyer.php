<?php

namespace App\Filament\Platform\Resources\Buyers\Pages;

use App\Filament\Platform\Resources\Buyers\BuyerResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBuyer extends ViewRecord
{
    protected static string $resource = BuyerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->disabled(
                    fn (User $record): bool =>
                        $record->is_platform_admin === true
                        || $record->entities()->exists(),
                )
                ->authorize(
                    fn (User $record): bool =>
                        BuyerResource::canEdit($record),
                ),

            DeleteAction::make()
                ->visible(fn (User $record): bool => BuyerResource::canDelete($record))
                ->authorize(fn (User $record): bool => BuyerResource::canDelete($record))
                ->using(function (User $record): bool {
                    app(\App\Services\DeleteUserAccountService::class)
                        ->execute($record);

                    return true;
                })
                ->successRedirectUrl(BuyerResource::getUrl('index')),

        ];
    }
}
