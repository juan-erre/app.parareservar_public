<?php

namespace App\Filament\Platform\Resources\PreEntities\Pages;

use App\Enums\PlanStatus;
use App\Enums\PreEntityStatus;
use App\Filament\Platform\Resources\PreEntities\PreEntityResource;
use App\Models\Plan;
use App\Models\PreEntity;
use App\Models\User;
use App\Services\PreEntityReviewService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewPreEntity extends ViewRecord
{
    protected static string $resource = PreEntityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->label('Aprobar solicitud')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Aprobar solicitud')
                ->modalDescription(
                    'Se creará la entidad, se asignará al usuario solicitante como propietario y se activará su acceso. Selecciona el plan de suscripción que tendrá la entidad.',
                )
                ->modalSubmitActionLabel('Aprobar y crear entidad')
                ->form([
                    Select::make('subscription_plan_id')
                        ->label('Plan de suscripción')
                        ->options(
                            fn (): array => Plan::query()
                                ->where('status', PlanStatus::Active)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all(),
                        )
                        ->required()
                        ->searchable()
                        ->preload()
                        ->helperText(
                            'Solo se muestran los planes activos.',
                        ),
                ])
                ->visible(
                    fn (PreEntity $record): bool => $this->isReviewable($record),
                )
                ->action(function (array $data, PreEntity $record): void {
                    /** @var User $admin */
                    $admin = auth()->user();

                    app(PreEntityReviewService::class)->approve(
                        $record,
                        $admin,
                        (int) $data['subscription_plan_id'],
                    );

                    $record->refresh();
                })
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title('Solicitud aprobada')
                        ->body('La entidad se ha creado correctamente.'),
                ),

            Action::make('reject')
                ->label('Rechazar solicitud')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Rechazar solicitud')
                ->modalDescription(
                    'La solicitud quedará rechazada y no podrá volver a tramitarse.',
                )
                ->modalSubmitActionLabel('Rechazar')
                ->form([
                    Textarea::make('rejection_reason')
                        ->label('Motivo del rechazo')
                        ->rows(4)
                        ->maxLength(10000)
                        ->nullable(),
                ])
                ->visible(
                    fn (PreEntity $record): bool => $this->isReviewable($record),
                )
                ->action(function (array $data, PreEntity $record): void {
                    /** @var User $admin */
                    $admin = auth()->user();

                    app(PreEntityReviewService::class)->reject(
                        $record,
                        $admin,
                        $data['rejection_reason'] ?? null,
                    );

                    $record->refresh();
                })
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title('Solicitud rechazada'),
                ),

            Action::make('changeStatus')
                ->label('Cambiar estado')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Cambiar estado de la solicitud')
                ->modalSubmitActionLabel('Guardar estado')
                ->form([
                    Select::make('status')
                        ->label('Nuevo estado')
                        ->options([
                            PreEntityStatus::Pending->value => 'Pendiente',
                            PreEntityStatus::NeedsInformation->value => 'Necesita información',
                        ])
                        ->required(),
                ])
                ->fillForm(
                    fn (PreEntity $record): array => [
                        'status' => $record->status->value,
                    ],
                )
                ->visible(
                    fn (PreEntity $record): bool => $this->isReviewable($record),
                )
                ->action(function (array $data, PreEntity $record): void {
                    /** @var User $admin */
                    $admin = auth()->user();

                    app(PreEntityReviewService::class)->changeStatus(
                        $record,
                        $admin,
                        PreEntityStatus::from($data['status']),
                    );

                    $record->refresh();
                })
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title('Estado actualizado'),
                ),
        ];
    }

    private function isReviewable(PreEntity $record): bool
    {
        return in_array(
            $record->status,
            [
                PreEntityStatus::Pending,
                PreEntityStatus::NeedsInformation,
            ],
            true,
        );
    }
}
