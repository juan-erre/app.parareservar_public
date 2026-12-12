<?php

namespace App\Filament\Platform\Resources\PlanCommissionTiers\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanCommissionTierInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Tramo de comisión')
                    ->schema([
                        TextEntry::make('plan.name')
                            ->label('Plan:')
                            ->color(fn ($record): string => match ($record->plan?->slug) {
                                'free' => 'success',
                                'pro' => 'info',
                                'enterprise' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('min_pvp')
                            ->label('PVP mínimo:')
                            ->money('EUR'),

                        TextEntry::make('max_pvp')
                            ->label('PVP máximo:')
                            ->formatStateUsing(
                                fn ($state): string => $state === null
                                    ? 'Sin límite'
                                    : number_format((float) $state, 2, ',', '.') . ' €',
                            ),

                        TextEntry::make('percentage')
                            ->label('Comisión:')
                            ->suffix('%'),
                    ])
                    ->columns(4),

                Section::make('Registros')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Creado:')
                            ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),

                        TextEntry::make('updated_at')
                            ->label('Actualizado:')
                            ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),
                    ])
                    ->columns(2),
            ]);
    }
}