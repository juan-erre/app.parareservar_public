<?php

namespace App\Filament\Platform\Resources\GuestBuyers\Schemas;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GuestBuyerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Comprador')
                ->schema([
                    TextEntry::make('guest_name')
                        ->label('Nombre:'),

                    TextEntry::make('guest_email')
                        ->label('Email:'),

                    TextEntry::make('guest_phone')
                        ->label('Teléfono:')
                        ->placeholder('No indicado')
                        ->formatStateUsing(
                            fn (?string $state): ?string => filled($state)
                                ? trim($state)
                                : null,
                        ),

                    TextEntry::make('successful_orders_count')
                        ->label('Reservas realizadas (Agrupación de Order por email)')
                        ->state(
                            fn (Order $record): int => Order::query()
                                ->whereNull('user_id')
                                ->where('status', OrderStatus::Paid)
                                ->whereNotNull('guest_email')
                                ->whereRaw("TRIM(guest_email) <> ''")
                                ->whereRaw(
                                    'LOWER(TRIM(guest_email)) = LOWER(TRIM(?))',
                                    [$record->guest_email],
                                )
                                ->whereNotExists(function ($query): void {
                                    $query
                                        ->selectRaw('1')
                                        ->from('users')
                                        ->whereRaw(
                                            'LOWER(TRIM(users.email)) = LOWER(TRIM(orders.guest_email))'
                                        );
                                })
                                ->count()
                        ),

                    TextEntry::make('created_at')
                        ->label('Último pedido (Order)')
                        ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),

                    TextEntry::make('entity.name')
                        ->label('Entidad del último pedido (Order)'),
                ])
                ->columns(2),
                
        ]);
    }
}