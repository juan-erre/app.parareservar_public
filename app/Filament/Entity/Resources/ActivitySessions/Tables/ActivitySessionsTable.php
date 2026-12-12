<?php

namespace App\Filament\Entity\Resources\ActivitySessions\Tables;

use App\Enums\ActivitySessionStatus;
use App\Enums\ActivityStatus;
use App\Enums\BookingType;
use App\Filament\Entity\Resources\ActivitySessions\ActivitySessionResource;
use App\Models\ActivitySession;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActivitySessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('activity.name_es')
                    ->label('Actividad')
                    ->searchable()
                    ->weight('medium'),

                TextColumn::make('activity.booking_type')
                    ->label('Modalidad')
                    ->formatStateUsing(
                        fn (BookingType|string|null $state): string => match (
                            $state instanceof BookingType
                                ? $state
                                : BookingType::tryFrom((string) $state)
                        ) {
                            BookingType::SingleEvent => 'Evento único',
                            BookingType::Session => 'Por sesiones',
                            default => '—',
                        },
                    )
                    ->color(
                        fn (BookingType|string|null $state): string => match (
                            $state instanceof BookingType
                                ? $state
                                : BookingType::tryFrom((string) $state)
                        ) {
                            BookingType::SingleEvent => 'primary',
                            BookingType::Session => 'info',
                            default => 'gray',
                        },
                    ),

                TextColumn::make('session_number')
                    ->label('N.º de sesión')
                    ->state(function (ActivitySession $record): ?int {
                        if ($record->activity->booking_type === BookingType::SingleEvent) {
                            return null;
                        }

                        return $record->activity
                            ->sessions()
                            ->where(function (Builder $query) use ($record): void {
                                $query
                                    ->where('starts_at', '<', $record->starts_at)
                                    ->orWhere(function (Builder $query) use ($record): void {
                                        $query
                                            ->where('starts_at', '=', $record->starts_at)
                                            ->where('id', '<=', $record->getKey());
                                    });
                            })
                            ->count();
                    })
                    ->placeholder('—')
                    ->alignCenter(),

                TextColumn::make('accessibility_indicator')
                    ->label('Accesible')
                    ->state(fn (ActivitySession $record): string => '●')
                    ->color(
                        fn (ActivitySession $record): string =>
                            self::isAccessible($record)
                                ? 'success'
                                : 'gray',
                    )
                    ->tooltip(
                        fn (ActivitySession $record): string =>
                            self::isAccessible($record)
                                ? 'Sesión accesible para usuarios'
                                : 'Sesión no accesible para usuarios',
                    )
                    ->alignCenter(),

                TextColumn::make('starts_at')
                    ->label('Inicio')
                    ->dateTime('d/m/Y H:i', timezone: 'Europe/Madrid')
                    ->placeholder('Sin fecha'),

                TextColumn::make('ends_at')
                    ->label('Fin')
                    ->dateTime('d/m/Y H:i', timezone: 'Europe/Madrid')
                    ->placeholder('Sin fecha'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('Ver')
                    ->icon('heroicon-o-eye')
                    ->url(
                        fn (ActivitySession $record): string =>
                            ActivitySessionResource::getUrl('view', [
                                'record' => $record->getKey(),
                            ]),
                    )
                    ->visible(
                        fn (ActivitySession $record): bool =>
                            auth()->user()?->can('view', $record) ?? false,
                    ),

                Action::make('edit')
                    ->label('Editar')
                    ->icon('heroicon-o-pencil-square')
                    ->url(
                        fn (ActivitySession $record): string =>
                            ActivitySessionResource::getUrl('edit', [
                                'record' => $record->getKey(),
                            ]),
                    )
                    ->visible(
                        fn (ActivitySession $record): bool =>
                            auth()->user()?->can('update', $record) ?? false,
                    ),
            ]);
    }

    /**
     * Determina si la sesión está accesible para los usuarios.
     */
    protected static function isAccessible(
        ActivitySession $record,
    ): bool {
        if ($record->activity->status === ActivityStatus::Draft) {
            return false;
        }

        return in_array($record->status, [
            ActivitySessionStatus::Open,
            ActivitySessionStatus::Scheduled,
        ], true);
    }
}
