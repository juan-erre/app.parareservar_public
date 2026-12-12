<?php

namespace App\Filament\Entity\Resources\ActivitySessions\Schemas;

use App\Enums\ActivitySessionStatus;
use App\Enums\BookingType;
use App\Models\ActivitySession;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ActivitySessionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación')
                    ->schema([
                        TextEntry::make('activity.name_es')
                            ->label('Actividad:'),

                        TextEntry::make('session_number')
                            ->label('Sesión nº:')
                            ->state(
                                fn (ActivitySession $record): ?int =>
                                    $record->activity->booking_type === BookingType::SingleEvent
                                        ? null
                                        : self::getSessionNumber($record),
                            )
                            ->placeholder('—')
                            ->visible(
                                fn (ActivitySession $record): bool =>
                                    $record->activity->booking_type !== BookingType::SingleEvent,
                            ),

                        TextEntry::make('status')
                            ->label('Estado:')
                            ->badge()
                            ->formatStateUsing(
                                fn (
                                    ActivitySessionStatus|string|null $state,
                                ): string => match (
                                    $state instanceof ActivitySessionStatus
                                        ? $state
                                        : ActivitySessionStatus::tryFrom(
                                            (string) $state,
                                        )
                                ) {
                                    ActivitySessionStatus::Inactive => 'Inactiva',
                                    ActivitySessionStatus::Scheduled => 'Programada',
                                    ActivitySessionStatus::Open => 'Abierta',
                                    ActivitySessionStatus::Closed => 'Cerrada',
                                    ActivitySessionStatus::Cancelled => 'Cancelada',
                                    ActivitySessionStatus::Finished => 'Finalizada',
                                    ActivitySessionStatus::Archived => 'Archivada',
                                    default => '—',
                                },
                            )
                            ->color(
                                fn (
                                    ActivitySessionStatus|string|null $state,
                                ): string => match (
                                    $state instanceof ActivitySessionStatus
                                        ? $state
                                        : ActivitySessionStatus::tryFrom(
                                            (string) $state,
                                        )
                                ) {
                                    ActivitySessionStatus::Inactive => 'gray',
                                    ActivitySessionStatus::Scheduled => 'info',
                                    ActivitySessionStatus::Open => 'success',
                                    ActivitySessionStatus::Closed => 'warning',
                                    ActivitySessionStatus::Cancelled => 'danger',
                                    ActivitySessionStatus::Finished => 'gray',
                                    ActivitySessionStatus::Archived => 'gray',
                                    default => 'gray',
                                },
                            ),
                    ])
                    ->columns(2),

                Section::make('Datos de la sesión')
                    ->schema([
                        TextEntry::make('starts_at')
                            ->label('Inicio de sesión:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('ends_at')
                            ->label('Fin de sesión:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('venue.name_es')
                            ->label('Recinto:')
                            ->placeholder('Sin recinto asignado'),

                        TextEntry::make('capacity')
                            ->label('Aforo máximo:')
                            ->formatStateUsing(
                                fn ($state): string => $state === null
                                    ? 'Sin límite global'
                                    : (string) $state,
                            )
                            ->placeholder('Sin límite asignado'),
                    ])
                    ->columns(2),

                Section::make('Periodo habilitado para reservar')
                    ->schema([
                        TextEntry::make('sales_start_at')
                            ->label('Inicio:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('Sin definir'),

                        TextEntry::make('sales_end_at')
                            ->label('Fin:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('Sin definir'),
                    ])
                    ->columns(2),

                Section::make('Registros')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Sesión creada el:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('updated_at')
                            ->label('Última modificación:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),
                    ])
                    ->columns(2),
            ]);
    }

    protected static function getSessionNumber(
        ActivitySession $record,
    ): int {
        return $record->activity
            ->sessions()
            ->where(function ($query) use ($record): void {
                $query
                    ->where('starts_at', '<', $record->starts_at)
                    ->orWhere(function ($query) use ($record): void {
                        $query
                            ->where('starts_at', '=', $record->starts_at)
                            ->where('id', '<=', $record->getKey());
                    });
            })
            ->count();
    }
}
