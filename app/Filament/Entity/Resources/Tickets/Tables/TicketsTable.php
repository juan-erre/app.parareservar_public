<?php

namespace App\Filament\Entity\Resources\Tickets\Tables;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('buyer_name')
                    ->label('Comprador')
                    ->state(
                        fn (Ticket $record): ?string =>
                            $record->order?->user?->getFilamentName()
                            ?: $record->order?->guest_name,
                    )
                    ->placeholder('—'),

                TextColumn::make('holder_name')
                    ->label('Titular')
                    ->placeholder('—'),

                TextColumn::make('activity.name_es')
                    ->label('Actividad')
                    ->placeholder('—'),

                TextColumn::make('activitySession.starts_at')
                    ->label('Sesión')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    )
                    ->placeholder('—'),

                TextColumn::make('sessionTicketType.ticketType.name_es')
                    ->label('Tipo de entrada')
                    ->placeholder('—'),

                TextColumn::make('session_seat_id')
                    ->label('Asiento')
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(
                        fn (TicketStatus|string|null $state): string =>
                            match (
                                $state instanceof TicketStatus
                                    ? $state
                                    : TicketStatus::tryFrom((string) $state)
                            ) {
                                TicketStatus::Issued => 'success',
                                TicketStatus::Used => 'info',
                                TicketStatus::Cancelled => 'danger',
                                TicketStatus::Refunded => 'gray',
                                TicketStatus::Expired => 'warning',
                                default => 'gray',
                            },
                    )
                    ->formatStateUsing(
                        fn (TicketStatus|string|null $state): string =>
                            match (
                                $state instanceof TicketStatus
                                    ? $state
                                    : TicketStatus::tryFrom((string) $state)
                            ) {
                                TicketStatus::Issued => 'Emitida',
                                TicketStatus::Used => 'Utilizada',
                                TicketStatus::Cancelled => 'Cancelada',
                                TicketStatus::Refunded => 'Reembolsada',
                                TicketStatus::Expired => 'Expirada',
                                default => '—',
                            },
                    )
                    ->sortable(),

                TextColumn::make('issued_at')
                    ->label('Emitida el')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    )
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        TicketStatus::Issued->value => 'Emitida',
                        TicketStatus::Used->value => 'Utilizada',
                        TicketStatus::Cancelled->value => 'Cancelada',
                        TicketStatus::Refunded->value => 'Reembolsada',
                        TicketStatus::Expired->value => 'Expirada',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('issued_at', 'desc');
    }
}