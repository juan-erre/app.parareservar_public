<?php

namespace App\Filament\Platform\Resources\Plans\Schemas;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nombre:')
                    ->required()
                    ->maxLength(100),

                Select::make('status')
                    ->label('Estado:')
                    ->options(PlanStatus::options())
                    ->required()
                    ->native(false)
                    ->rule(function (?Plan $record) {
                        return function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                            if (! $record || $value !== PlanStatus::Inactive->value) {
                                return;
                            }

                            $currentStatus = $record->getRawOriginal('status');

                            if (
                                in_array($currentStatus, [
                                    PlanStatus::Active->value,
                                    PlanStatus::Retired->value,
                                ], true)
                                && $record->subscriptions()
                                    ->where('status', '!=', SubscriptionStatus::Cancelled->value)
                                    ->exists()
                            ) {
                                $fail('No se puede desactivar un plan que tiene suscripciones que no están canceladas.');
                            }
                        };
                    }),

                Textarea::make('description_es')
                    ->label('Descripción:')
                    ->rows(4)
                    ->columnSpanFull(),

                TextInput::make('price_monthly')
                    ->label('Cuota mensual:')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(99999999.99)
                    ->step(0.01)
                    ->prefix('€'),

                TextInput::make('price_yearly')
                    ->label('Cuota anual:')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(99999999.99)
                    ->step(0.01)
                    ->prefix('€'),

                TextInput::make('commission_fixed_amount')
                    ->label('Comisión fija:')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(99999999.99)
                    ->step(0.01)
                    ->prefix('€'),
            ]);
    }
}
