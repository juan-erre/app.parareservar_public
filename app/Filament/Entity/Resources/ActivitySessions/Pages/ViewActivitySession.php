<?php

namespace App\Filament\Entity\Resources\ActivitySessions\Pages;

use App\Filament\Entity\Resources\ActivitySessions\ActivitySessionResource;
use App\Filament\Entity\Resources\ActivitySessions\Schemas\ActivitySessionInfolist;
use App\Models\ActivitySession;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

class ViewActivitySession extends ViewRecord
{
    protected static string $resource = ActivitySessionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        Gate::authorize('view', $this->getRecord());
    }

    public function infolist(Schema $schema): Schema
    {
        return ActivitySessionInfolist::configure($schema);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Editar')
                ->visible(
                    fn (ActivitySession $record): bool =>
                        Gate::allows('update', $record),
                ),
        ];
    }
}
