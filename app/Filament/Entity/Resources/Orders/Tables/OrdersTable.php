<?php

namespace App\Filament\Entity\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('reservation.id')
                    ->label('Nº reserva')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(
                        fn (OrderStatus|string|null $state): string =>
                            match (
                                $state instanceof OrderStatus
                                    ? $state
                                    : OrderStatus::tryFrom((string) $state)
                            ) {
                                OrderStatus::Pending => 'warning',
                                OrderStatus::Paid => 'success',
                                OrderStatus::Cancelled => 'danger',
                                OrderStatus::PartiallyRefunded => 'warning',
                                OrderStatus::Refunded => 'gray',
                                default => 'gray',
                            },
                    )
                    ->formatStateUsing(
                        fn (OrderStatus|string|null $state): string =>
                            match (
                                $state instanceof OrderStatus
                                    ? $state
                                    : OrderStatus::tryFrom((string) $state)
                            ) {
                                OrderStatus::Pending => 'Pendiente',
                                OrderStatus::Paid => 'Pagado',
                                OrderStatus::Cancelled => 'Cancelado',
                                OrderStatus::PartiallyRefunded => 'Reembolsado parcialmente',
                                OrderStatus::Refunded => 'Reembolsado',
                                default => '—',
                            },
                    )
                    ->sortable(),

                TextColumn::make('total')
                    ->label('Total')
                    ->money('EUR')
                    ->sortable(),

                TextColumn::make('buyer_name')
                    ->label('Comprador')
                    ->state(
                        fn (Order $record): ?string =>
                            $record->user?->getFilamentName()
                            ?: $record->guest_name,
                    )
                    ->placeholder('—'),

                TextColumn::make('buyer_email')
                    ->label('Correo')
                    ->state(
                        fn (Order $record): ?string =>
                            $record->user?->email
                            ?: $record->guest_email,
                    )
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    )
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(
                        collect(OrderStatus::cases())
                            ->mapWithKeys(
                                fn (OrderStatus $status): array => [
                                    $status->value => match ($status) {
                                        OrderStatus::Pending => 'Pendiente',
                                        OrderStatus::Paid => 'Pagado',
                                        OrderStatus::Cancelled => 'Cancelado',
                                        OrderStatus::PartiallyRefunded => 'Reembolsado parcialmente',
                                        OrderStatus::Refunded => 'Reembolsado',
                                    },
                                ],
                            )
                            ->all(),
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
