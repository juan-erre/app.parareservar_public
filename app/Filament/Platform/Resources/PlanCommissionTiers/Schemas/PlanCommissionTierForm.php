<?php

namespace App\Filament\Platform\Resources\PlanCommissionTiers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PlanCommissionTierForm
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
                    ->disabled(
                        fn (string $operation): bool => $operation === 'edit'
                    ),

                TextInput::make('min_pvp')
                    ->label('PVP mínimo:')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(99999999.99)
                    ->step(0.01),

                TextInput::make('max_pvp')
                    ->label('PVP máximo:')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(99999999.99)
                    ->step(0.01)
                    ->rules([
                        function () {
                            return function (
                                string $attribute,
                                mixed $value,
                                \Closure $fail,
                            ): void {
                                if (
                                    $value !== null
                                    && $value !== ''
                                    && request()->input('data.min_pvp') !== null
                                    && (float) $value <= (float) request()->input('data.min_pvp')
                                ) {
                                    $fail(
                                        'El PVP máximo debe ser superior al PVP mínimo.'
                                    );
                                }
                            };
                        },
                    ])
                    ->helperText(
                        'Deja vacío para que el tramo no tenga límite superior.'
                    ),

                TextInput::make('percentage')
                    ->label('Porcentaje:')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(100)
                    ->step(0.01)
                    ->suffix('%'),
            ]);
    }
}
