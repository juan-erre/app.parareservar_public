<?php

namespace App\Filament\Platform\Resources\PlanFeatures\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanFeatureInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Funcionalidad')
                    ->schema([
                        TextEntry::make('plan.name')
                            ->label('Plan')
                            ->color(fn ($record): string => match ($record->plan?->slug) {
                                'free' => 'success',
                                'pro' => 'info',
                                'enterprise' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('code')
                            ->label('Nombre')
                            ->formatStateUsing(
                                fn (?string $state): string => match ($state) {
                                    'ticket_transfers' => 'Transferencia de entradas',
                                    'ticket_validation' => 'Validación de entradas',
                                    'custom_branding' => 'Personalización de marca',
                                    'reminder_automation' => 'Automatización de recordatorios',
                                    'advanced_reports' => 'Informes avanzados',
                                    default => $state ?? 'Sin especificar',
                                },
                            ),

                        TextEntry::make('enabled')
                            ->label('Estado')
                            ->badge()
                            ->formatStateUsing(
                                fn (bool $state): string => $state
                                    ? 'Activada'
                                    : 'Desactivada',
                            )
                            ->color(
                                fn (bool $state): string => $state
                                    ? 'success'
                                    : 'gray',
                            ),
                    ])
                    ->columns(3),

                Section::make('Registros')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Creada')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('updated_at')
                            ->label('Actualizada')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),
                    ])
                    ->columns(2),
            ]);
    }
}
