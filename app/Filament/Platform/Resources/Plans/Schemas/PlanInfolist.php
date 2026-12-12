<?php

namespace App\Filament\Platform\Resources\Plans\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use App\Enums\PlanStatus;

class PlanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Características')
                    ->schema([
                        TextEntry::make('name')
                            ->label('Nombre:')
                            ->color(fn ($record): string => match ($record->slug) {
                                    'free' => 'success',
                                    'pro' => 'info',
                                    'enterprise' => 'danger',
                                    default => 'gray',
                                }),

                        TextEntry::make('status')
                            ->label('Estado:')
                            ->badge()
                            ->formatStateUsing(
                                fn (PlanStatus $state): string => match ($state) {
                                    PlanStatus::Active => 'Activo',
                                    PlanStatus::Inactive => 'Inactivo',
                                    PlanStatus::Retired => 'En retirada',
                                },
                            )
                            ->color(
                                fn (PlanStatus $state): string => match ($state) {
                                    PlanStatus::Active => 'success',
                                    PlanStatus::Inactive => 'grey',
                                    PlanStatus::Retired => 'warning',
                                },
                            ),

                        TextEntry::make('active_subscriptions_count')
                            ->label('Suscripciones activas:')
                            ->numeric(),

                        TextEntry::make('description_es')
                            ->label('Descripción:')
                            ->placeholder('Sin descripción'),
                    ])
                    ->columns(2),

                Section::make('Precios')
                    ->schema([
                        TextEntry::make('price_monthly')
                            ->label('Cuota mensual:')
                            ->money('EUR'),

                        TextEntry::make('price_yearly')
                            ->label('Cuota anual:')
                            ->money('EUR'),

                        TextEntry::make('commission_fixed_amount')
                            ->label('Comisión fija:')
                            ->money('EUR'),
                    ])
                    ->columns(3),

                Section::make('Registros')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Creado:')
                            ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),

                        TextEntry::make('updated_at')
                            ->label('Actualizado:')
                            ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),

                        TextEntry::make('deleted_at')
                            ->label('Eliminado:')
                            ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid')
                            ->placeholder('No eliminado'),
                    ])
                    ->columns(2),
            ]);
    }
}