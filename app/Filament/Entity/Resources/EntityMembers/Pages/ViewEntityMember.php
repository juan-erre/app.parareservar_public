<?php

namespace App\Filament\Entity\Resources\EntityMembers\Pages;

use App\Filament\Entity\Resources\EntityMembers\EntityMemberResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEntityMember extends ViewRecord
{
    protected static string $resource = EntityMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(function (): bool {
                    $record = $this->record;

                    if (auth()->id() === $record->user_id) {
                        return false;
                    }

                    $isOwner = app(\App\Services\EntityMemberService::class)
                        ->userHasRole(
                            $record->user,
                            $record->entity_id,
                            \App\Enums\RoleName::Owner,
                        );

                    return ! $isOwner
                        && \App\Filament\Entity\Resources\EntityMembers\EntityMemberResource::canEdit($record);
                }),
        ];
    }
}
