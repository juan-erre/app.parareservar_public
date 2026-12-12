<?php

namespace App\Filament\Platform\Resources\PlanLimits\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PlanLimitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('plan_id')
                    ->label('Plan:')
                    ->relationship('plan', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabled(fn (string $operation): bool => $operation === 'edit'),

                Select::make('code')
                    ->label('Limitación:')
                    ->options([
                        'activities' => 'Número de actividades',
                    ])
                    ->default('activities')
                    ->required()
                    ->disabled()
                    ->dehydrated(),

                TextInput::make('value')
                    ->label('Valor límite:')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(9999999999.99)
                    ->step(0.01)
                    ->helperText('Deja vacío para indicar que el límite es ilimitado.'),
            ]);
    }
}