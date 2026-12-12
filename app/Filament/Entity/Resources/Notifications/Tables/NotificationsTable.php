<?php

namespace App\Filament\Entity\Resources\Notifications\Tables;

use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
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
                            ? 'Sin leer'
                            : 'Si',
                    )
                    ->color(
                        fn ($state): string => $state === null
                            ? 'warning'
                            : 'success',
                    ),

                TextColumn::make('data.event')
                    ->label('Proceso')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(
                        fn (?string $state): string => match ($state) {
                            'entity.ticket_payment_received' =>
                                'Pago de entradas recibido',
                            'entity.subscription_payment_pending' =>
                                'Pago de suscripción pendiente',
                            'entity.subscription_expired' =>
                                'Suscripción caducada',
                            'entity.invitation_accepted' =>
                                'Invitación aceptada',
                            'entity.reservation_completed' =>
                                'Reserva completada',
                            default => $state ?? 'Sin especificar',
                        },
                    )
                    ->searchable()
                    ->sortable(),

                TextColumn::make('data.user_email')
                    ->label('Usuario relacionado')
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('data.buyer_email')
                    ->label('Comprador relacionado')
                    ->placeholder('—')
                    ->searchable(),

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
                ViewAction::make()
                    ->label('Consultar'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markAsRead')
                        ->label('Marcar como leídas')
                        ->icon('heroicon-o-check-circle')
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
