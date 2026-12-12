<?php

namespace App\Filament\Entity\Resources\ActivitySessions\Pages;

use App\Filament\Entity\Resources\ActivitySessions\ActivitySessionResource;
use App\Models\ActivitySession;
use App\Services\ActivitySessionService;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class EditActivitySession extends EditRecord
{
    protected static string $resource = ActivitySessionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        Gate::authorize('update', $this->getRecord());
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        Gate::authorize('update', $record);

        // La actividad no se puede cambiar desde la edición.
        unset($data['activity_id']);

        return app(ActivitySessionService::class)->update(
            $record,
            $data,
        );
    }

    protected function getRedirectUrl(): string
    {
        return ActivitySessionResource::getUrl('view', [
            'record' => $this->getRecord()->getKey(),
        ]);
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Sesión actualizada correctamente');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Eliminar sesión')
                ->authorize(
                    fn (): bool => Gate::allows(
                        'delete',
                        $this->getRecord(),
                    ),
                )
                ->using(function (ActivitySession $record): void {
                    Gate::authorize('delete', $record);

                    app(ActivitySessionService::class)->delete($record);
                })
                ->successRedirectUrl(
                    ActivitySessionResource::getUrl('index'),
                ),
        ];
    }
}
