<?php

namespace App\Filament\Platform\Resources\Notifications\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;

class NotificationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('read_at')
                    ->label('Leída')
                    ->formatStateUsing(
                        fn ($state): string => $state === null
                            ? 'No'
                            : 'Sí',
                    )
                    ->color(
                        fn ($state): string => $state === null
                            ? 'warning'
                            : 'success',
                    )
                    ->sortable(),

                TextColumn::make('data.event')
                    ->label('Proceso')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'platform.entity_registered' => 'Entidad registrada',
                        'platform.pre_entity_submitted' => 'Nueva solicitud de entidad (email)',
                        'platform.demo_account_login' => 'Acceso a cuenta demo (email)',
                        'platform.activity_created' => 'Actividad creada',
                        'platform.ticket_payment_received' => 'Pago de entrada recibido',
                        'platform.subscription_payment_pending' => 'Pago de suscripción pendiente (email)',
                        'platform.subscription_expired' => 'Suscripción expirada (email)',
                        'platform.user_registered' => 'Nuevo usuario registrado',
                        default => $state ?? 'Sin especificar',
                    })
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('data.entity_name')
                    ->label('Entidad relacionada')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('data.pre_entity_name')
                    ->label('Pre-entidad relacionada')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('data.user_email')
                    ->label('Usuario relacionado')
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('data.access_type')
                    ->label('Tipo de acceso')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('data.buyer_email')
                    ->label('Comprador relacionado')
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('notifiable_id')
                    ->label('Destinatario')
                    ->formatStateUsing(fn ($state) => match ((int) $state) {
                        1 => 'Administrador de la plataforma',
                        default => $state,
                    })
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Recibida')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    )
                    ->sortable(),

            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markAsRead')
                        ->label('Marcar como leídas')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(
                            function (Collection $records): void {
                                $records->each(
                                    function (
                                        DatabaseNotification $record,
                                    ): void {
                                        if ($record->read_at === null) {
                                            $record->markAsRead();
                                        }
                                    },
                                );
                            },
                        )
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}
