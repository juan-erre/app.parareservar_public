<?php

namespace App\Filament\Entity\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información del pedido')
                    ->schema([
                        TextEntry::make('number')
                            ->label('Número de pedido:'),

                        TextEntry::make('status')
                            ->label('Estado:')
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
                            ),

                        TextEntry::make('created_at')
                            ->label('Fecha del pedido:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('paid_at')
                            ->label('Pagado el:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),

                        TextEntry::make('cancelled_at')
                            ->label('Cancelado el:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Comprador')
                    ->schema([
                        TextEntry::make('buyer_name')
                            ->label('Nombre:')
                            ->state(
                                fn (Order $record): ?string =>
                                    $record->user?->getFilamentName()
                                    ?: $record->guest_name,
                            )
                            ->placeholder('—'),

                        TextEntry::make('buyer_email')
                            ->label('Correo electrónico:')
                            ->state(
                                fn (Order $record): ?string =>
                                    $record->user?->email
                                    ?: $record->guest_email,
                            )
                            ->placeholder('—'),

                        TextEntry::make('guest_phone')
                            ->label('Teléfono:')
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Actividad y Reserva')
                    ->schema([

                        TextEntry::make('reservation.activity.name_es')
                            ->label('Actividad:')
                            ->placeholder('—'),

                        TextEntry::make('reservation.activitySession.starts_at')
                            ->label('Inicio de sesión:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),

                        TextEntry::make('reservation.id')
                            ->label('Referencia de la reserva:')
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Artículos')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                TextEntry::make('description')
                                    ->label('Concepto:'),

                                TextEntry::make('quantity')
                                    ->label('Cantidad:'),

                                TextEntry::make('unit_price')
                                    ->label('Precio unitario:')
                                    ->money('EUR'),

                                TextEntry::make('subtotal')
                                    ->label('Subtotal:')
                                    ->money('EUR')
                                    ->hidden(),

                                TextEntry::make('tax')
                                    ->label('Impuestos:')
                                    ->money('EUR'),

                                TextEntry::make('fees')
                                    ->label('Gastos:')
                                    ->money('EUR')
                                    ->hidden(),

                                TextEntry::make('fee_tax')
                                    ->label('Impuestos de gastos:')
                                    ->money('EUR')
                                    ->hidden(),

                                TextEntry::make('donation')
                                    ->label('Donación:')
                                    ->money('EUR')
                                    ->hidden(),

                                TextEntry::make('platform_commission')
                                    ->label('Comisión de plataforma:')
                                    ->money('EUR')
                                    ->hidden(),

                                TextEntry::make('total')
                                    ->label('Total de línea:')
                                    ->money('EUR'),

                                RepeatableEntry::make('feeItems')
                                    ->label('Desglose de gastos de la línea:')
                                    ->schema([
                                        TextEntry::make('description')
                                            ->label('Concepto'),

                                        TextEntry::make('quantity')
                                            ->label('Cantidad'),

                                        TextEntry::make('rate')
                                            ->label('Tarifa')
                                            ->money('EUR'),

                                        TextEntry::make('amount')
                                            ->label('Importe')
                                            ->money('EUR'),

                                        TextEntry::make('tax_rate')
                                            ->label('Tipo impositivo')
                                            ->suffix('%'),

                                        TextEntry::make('tax')
                                            ->label('Impuesto')
                                            ->money('EUR'),
                                    ])
                                    ->columns(3)
                                    ->hidden(),
                            ])
                            ->columns(2),
                    ]),

                /*    
                Section::make('Gastos generales del pedido')
                    ->schema([
                        RepeatableEntry::make('feeItems')
                            ->label('')
                            ->schema([
                                TextEntry::make('description')
                                    ->label('Concepto'),

                                TextEntry::make('quantity')
                                    ->label('Cantidad'),

                                TextEntry::make('rate')
                                    ->label('Tarifa')
                                    ->money('EUR'),

                                TextEntry::make('amount')
                                    ->label('Importe')
                                    ->money('EUR'),

                                TextEntry::make('tax_rate')
                                    ->label('Tipo impositivo')
                                    ->suffix('%'),

                                TextEntry::make('tax')
                                    ->label('Impuesto')
                                    ->money('EUR'),
                            ])
                            ->columns(3),
                    ]),

                Section::make('Resumen económico')
                    ->schema([
                        TextEntry::make('subtotal')
                            ->label('Subtotal')
                            ->money('EUR'),

                        TextEntry::make('discount')
                            ->label('Descuento')
                            ->money('EUR'),

                        TextEntry::make('tax')
                            ->label('Impuestos')
                            ->money('EUR'),

                        TextEntry::make('fees')
                            ->label('Gastos')
                            ->money('EUR'),

                        TextEntry::make('fee_tax')
                            ->label('Impuestos de gastos')
                            ->money('EUR'),

                        TextEntry::make('donation')
                            ->label('Donación')
                            ->money('EUR'),

                        TextEntry::make('platform_commission')
                            ->label('Comisión de plataforma')
                            ->money('EUR'),

                        TextEntry::make('total')
                            ->label('Total del pedido')
                            ->money('EUR')
                            ->weight('bold'),
                    ])
                    ->columns(2),

                Section::make('Pagos')
                    ->schema([
                        RepeatableEntry::make('payments')
                            ->label('')
                            ->schema([
                                TextEntry::make('provider')
                                    ->label('Proveedor'),

                                TextEntry::make('provider_payment_id')
                                    ->label('Referencia del proveedor')
                                    ->placeholder('—'),

                                TextEntry::make('status')
                                    ->label('Estado')
                                    ->badge()
                                    ->formatStateUsing(
                                        fn ($state): string =>
                                            $state instanceof \BackedEnum
                                                ? $state->value
                                                : (string) ($state ?? '—'),
                                    ),

                                TextEntry::make('amount')
                                    ->label('Importe')
                                    ->money('EUR'),

                                TextEntry::make('payment_method')
                                    ->label('Método')
                                    ->placeholder('—'),

                                TextEntry::make('paid_at')
                                    ->label('Pagado el')
                                    ->dateTime(
                                        'd \d\e F \d\e Y, H:i',
                                        timezone: 'Europe/Madrid',
                                    )
                                    ->placeholder('—'),
                            ])
                            ->columns(3),
                    ]),

                Section::make('Reembolsos')
                    ->schema([
                        RepeatableEntry::make('refunds')
                            ->label('')
                            ->schema([
                                TextEntry::make('provider_refund_id')
                                    ->label('Referencia')
                                    ->placeholder('—'),

                                TextEntry::make('amount')
                                    ->label('Importe')
                                    ->money('EUR'),

                                TextEntry::make('status')
                                    ->label('Estado')
                                    ->badge()
                                    ->formatStateUsing(
                                        fn ($state): string =>
                                            $state instanceof \BackedEnum
                                                ? $state->value
                                                : (string) ($state ?? '—'),
                                    ),

                                TextEntry::make('reason')
                                    ->label('Motivo')
                                    ->placeholder('—'),

                                TextEntry::make('completed_at')
                                    ->label('Completado el')
                                    ->dateTime(
                                        'd \d\e F \d\e Y, H:i',
                                        timezone: 'Europe/Madrid',
                                    )
                                    ->placeholder('—'),
                            ])
                            ->columns(2),
                    ]),
                */
                
                Section::make('Entradas emitidas')
                    ->schema([
                        RepeatableEntry::make('tickets')
                            ->label('')
                            ->schema([
                                TextEntry::make('id')
                                    ->label('Referencia del ticket:'),
                            ])
                            ->columns(2),
                    ]),
            ]);
    }
}
