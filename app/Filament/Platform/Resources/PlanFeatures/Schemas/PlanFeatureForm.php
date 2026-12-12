<?php

namespace App\Filament\Platform\Resources\PlanFeatures\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class PlanFeatureForm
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

                TextInput::make('code')
                    ->label('Funcionalidad:')
                    ->required()
                    ->maxLength(50)
                    ->alphaDash()
                    ->unique(
                        table: 'plan_features',
                        column: 'code',
                        ignoreRecord: true,
                        modifyRuleUsing: function (Rule $rule, callable $get): Rule {
                            return $rule->where(
                                'plan_id',
                                $get('plan_id'),
                            );
                        },
                    ),

                Toggle::make('enabled')
                    ->label('Activada')
                    ->default(false)
                    ->inline(false),
            ]);
    }
}