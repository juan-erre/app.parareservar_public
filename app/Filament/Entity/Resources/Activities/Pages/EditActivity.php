<?php

namespace App\Filament\Entity\Resources\Activities\Pages;

use App\Enums\ActivityStatus;
use App\Filament\Entity\Resources\Activities\ActivityResource;
use App\Models\Activity;
use App\Services\ActivityService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditActivity extends EditRecord
{
    protected static string $resource = ActivityResource::class;

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        return app(ActivityService::class)->update(
            $record,
            $data,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),

            DeleteAction::make()
                ->visible(fn (Activity $record): bool =>
                    ! $record->trashed()
                    && ! $this->hasReservationsOrTickets($record)
                )
                ->using(function (Activity $record): bool {
                    app(ActivityService::class)->delete($record);

                    return true;
                }),

            Action::make('archive')
                ->label('Archivar')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Archivar actividad')
                ->modalDescription(
                    'La actividad y sus sesiones quedarán archivadas. '
                    . 'No se eliminarán las reservas ni las entradas existentes.'
                )
                ->visible(fn (Activity $record): bool =>
                    ! $record->trashed()
                    && $this->hasReservationsOrTickets($record)
                    && $record->status !== ActivityStatus::Archived
                    && auth()->user()?->can('update', $record) === true
                )
                ->authorize(fn (Activity $record): bool =>
                    auth()->user()?->can('update', $record) === true
                )
                ->action(function (Activity $record): void {
                    app(ActivityService::class)->archive($record);
                })
                ->successRedirectUrl(
                    ActivityResource::getUrl(
                        'index',
                        panel: 'entity',
                    ),
                ),
        ];
    }

    private function hasReservationsOrTickets(Activity $record): bool
    {
        return $record->reservations()->exists()
            || $record->tickets()->exists();
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        abort_if($this->getRecord()->trashed(), 404);
    }
}
