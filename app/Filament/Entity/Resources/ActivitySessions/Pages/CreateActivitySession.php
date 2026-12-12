<?php

namespace App\Filament\Entity\Resources\ActivitySessions\Pages;

use App\Filament\Entity\Resources\ActivitySessions\ActivitySessionResource;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Services\ActivitySessionService;
use App\Tenancy\TenantContext;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CreateActivitySession extends CreateRecord
{
    protected static string $resource = ActivitySessionResource::class;

    public function mount(): void
    {
        Gate::authorize('create', ActivitySession::class);

        parent::mount();
    }

    protected function handleRecordCreation(array $data): Model
    {
        Gate::authorize('create', ActivitySession::class);

        $tenantContext = app(TenantContext::class);

        abort_unless($tenantContext->has(), 403);

        $activityId = $data['activity_id'] ?? null;

        if (blank($activityId)) {
            throw ValidationException::withMessages([
                'data.activity_id' => 'Debes seleccionar una actividad.',
            ]);
        }

        unset($data['activity_id']);

        $activity = Activity::query()
            ->where('entity_id', $tenantContext->id())
            ->whereKey($activityId)
            ->firstOrFail();

        Gate::authorize('view', $activity);

        return app(ActivitySessionService::class)->create(
            $activity,
            $data,
        );
    }

    protected function getRedirectUrl(): string
    {
        return ActivitySessionResource::getUrl('view', [
            'record' => $this->getRecord()->getKey(),
        ]);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Sesión creada correctamente');
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction(),
            $this->getCancelFormAction(),
        ];
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Crear sesión');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->label('Cancelar');
    }
}
