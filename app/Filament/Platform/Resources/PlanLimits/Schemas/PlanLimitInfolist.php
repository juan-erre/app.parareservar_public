<?php

namespace App\Filament\Platform\Resources\PlanLimits\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanLimitInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Límite')
                    ->schema([
                        TextEntry::make('plan.name')
                            ->label('Plan:')
                            ->color(fn ($record): string => match ($record->plan?->slug) {
                                'free' => 'success',
                                'pro' => 'info',
                                'enterprise' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('code')
                            ->label('Limitación:')
                            ->formatStateUsing(
                                fn (?string $state): string => match ($state) {
                                    'activities' => 'Número de actividades',
                                    default => $state ?? 'Sin especificar',
                                },
                            ),

                        TextEntry::make('value')
                            ->label('Valor límite:')
                            ->formatStateUsing(
                                fn ($state): string => $state === null
                                    ? 'Ilimitado'
                                    : number_format((float) $state),
                            )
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
                    ])
                    ->columns(2),
            ]);
    }
}