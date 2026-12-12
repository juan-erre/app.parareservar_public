<?php

namespace App\Filament\Entity\Resources\ActivitySessions\Pages;

use App\Filament\Entity\Resources\ActivitySessions\ActivitySessionResource;
use App\Models\ActivitySession;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListActivitySessions extends ListRecords
{
    protected static string $resource = ActivitySessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('Crear sesión')
                ->icon('heroicon-o-plus')
                ->url(
                    ActivitySessionResource::getUrl('create'),
                )
                ->visible(
                    fn (): bool =>
                        auth()->user()?->can('create', ActivitySession::class)
                        ?? false,
                ),
        ];
    }
}
