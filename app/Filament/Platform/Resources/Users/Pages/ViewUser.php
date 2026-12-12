<?php

namespace App\Filament\Platform\Resources\Users\Pages;

use App\Filament\Platform\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->disabled(
                    fn (User $record): bool =>
                        $record->is_platform_admin === true,
                )
                ->authorize(
                    fn (User $record): bool =>
                        UserResource::canEdit($record),
                ),

            DeleteAction::make()
                ->visible(fn (User $record): bool => UserResource::canDelete($record))
                ->authorize(fn (User $record): bool => UserResource::canDelete($record))
                ->using(function (User $record): bool {
                    app(\App\Services\DeleteUserAccountService::class)
                        ->execute($record);

                    return true;
                })
                ->successRedirectUrl(UserResource::getUrl('index')),

        ];
    }
}
