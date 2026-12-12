<?php

namespace App\Filament\Entity\Resources\ActivitySessions\Schemas;

use App\Enums\ActiveStatus;
use App\Enums\ActivitySessionStatus;
use App\Enums\ActivityStatus;
use App\Enums\BookingType;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\Venue;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ActivitySessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(self::components());
    }

    public static function components(): array
    {
        return [
            Select::make('activity_id')
                ->label('Actividad')
                ->options(fn (): array => self::availableActivities())
                ->searchable()
                ->preload()
                ->live()
                ->required()
                ->visible(
                    fn (?ActivitySession $record): bool => $record === null,
                ),

            Select::make('status')
                ->label('Estado de la sesión')
                ->options([
                    ActivitySessionStatus::Inactive->value => 'Inactiva',
                    ActivitySessionStatus::Scheduled->value => 'Programada',
                    ActivitySessionStatus::Open->value => 'Abierta',
                    ActivitySessionStatus::Closed->value => 'Cerrada',
                    ActivitySessionStatus::Cancelled->value => 'Cancelada',
                    ActivitySessionStatus::Finished->value => 'Finalizada',
                    ActivitySessionStatus::Archived->value => 'Archivada',
                ])
                ->required()
                ->native(false),

            DateTimePicker::make('starts_at')
                ->label('Inicio de la sesión')
                ->required()
                ->seconds(false)
                ->timezone('Europe/Madrid'),

            DateTimePicker::make('ends_at')
                ->label('Fin de la sesión')
                ->required()
                ->seconds(false)
                ->timezone('Europe/Madrid')
                ->after('starts_at'),

            Select::make('venue_id')
                ->label('Recinto')
                ->placeholder('Sin recinto asignado')
                ->options(
                    function (
                        Get $get,
                        ?ActivitySession $record,
                    ): array {
                        $activityId = $get('activity_id')
                            ?? $record?->activity_id;

                        if (! $activityId) {
                            return [];
                        }

                        $tenantContext = app(TenantContext::class);

                        if (! $tenantContext->has()) {
                            return [];
                        }

                        $activity = Activity::query()
                            ->whereKey($activityId)
                            ->where('entity_id', $tenantContext->id())
                            ->first();

                        if (! $activity) {
                            return [];
                        }

                        $venues = Venue::query()
                            ->where('entity_id', $activity->entity_id)
                            ->where(
                                'status',
                                ActiveStatus::Active->value,
                            )
                            ->get();

                        $currentVenueId = $record?->venue_id;

                        // Mantener visible el recinto asignado aunque
                        // posteriormente haya sido desactivado.
                        if (
                            $currentVenueId
                            && ! $venues->contains('id', $currentVenueId)
                        ) {
                            $currentVenue = Venue::query()
                                ->where('entity_id', $activity->entity_id)
                                ->find($currentVenueId);

                            if ($currentVenue) {
                                $venues->push($currentVenue);
                            }
                        }

                        return $venues
                            ->mapWithKeys(
                                fn (Venue $venue): array => [
                                    $venue->id => $venue->name_es,
                                ],
                            )
                            ->all();
                    },
                )
                ->searchable()
                ->preload()
                ->nullable()
                ->live()
                ->afterStateUpdated(
                    function (
                        mixed $state,
                        Get $get,
                        Set $set,
                        ?ActivitySession $record,
                    ): void {
                        $activityId = $get('activity_id')
                            ?? $record?->activity_id;

                        $venueCapacity = self::getVenueCapacity(
                            $state,
                            $activityId,
                        );

                        // Si se elimina el recinto o este no tiene
                        // aforo configurado, se limpia el aforo anterior.
                        $set('capacity', $venueCapacity);
                    },
                ),

            TextInput::make('capacity')
                ->label('Aforo máximo')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->nullable()
                ->afterStateHydrated(
                    function (
                        TextInput $component,
                        Get $get,
                        ?ActivitySession $record,
                    ): void {
                        $venueId = $get('venue_id');

                        $activityId = $get('activity_id')
                            ?? $record?->activity_id;

                        $venueCapacity = self::getVenueCapacity(
                            $venueId,
                            $activityId,
                        );

                        if ($venueCapacity !== null) {
                            $component->state($venueCapacity);
                        }
                    },
                )
                ->disabled(
                    function (
                        Get $get,
                        ?ActivitySession $record,
                    ): bool {
                        $venueId = $get('venue_id');

                        $activityId = $get('activity_id')
                            ?? $record?->activity_id;

                        return self::getVenueCapacity(
                            $venueId,
                            $activityId,
                        ) !== null;
                    },
                )
                ->helperText(
                    function (
                        Get $get,
                        ?ActivitySession $record,
                    ): string {
                        $venueId = $get('venue_id');

                        $activityId = $get('activity_id')
                            ?? $record?->activity_id;

                        if (
                            self::getVenueCapacity(
                                $venueId,
                                $activityId,
                            ) !== null
                        ) {
                            return 'El aforo se establece automáticamente según la capacidad máxima del recinto.';
                        }

                        return 'Déjalo vacío si la sesión no tiene un límite global de aforo.';
                    },
                ),

            DateTimePicker::make('sales_start_at')
                ->label('Inicio periodo de reserva')
                ->seconds(false)
                ->timezone('Europe/Madrid')
                ->nullable()
                ->beforeOrEqual('starts_at'),

            DateTimePicker::make('sales_end_at')
                ->label('Fin periodo de reserva')
                ->seconds(false)
                ->timezone('Europe/Madrid')
                ->nullable()
                ->beforeOrEqual('starts_at'),
        ];
    }

    protected static function getVenueCapacity(
        mixed $venueId,
        mixed $activityId,
    ): ?int {
        if (! $venueId || ! $activityId) {
            return null;
        }

        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            return null;
        }

        $activity = Activity::query()
            ->whereKey($activityId)
            ->where('entity_id', $tenantContext->id())
            ->first();

        if (! $activity) {
            return null;
        }

        $venue = Venue::query()
            ->whereKey($venueId)
            ->where('entity_id', $activity->entity_id)
            ->first();

        if ($venue?->capacity === null) {
            return null;
        }

        return (int) $venue->capacity;
    }

    protected static function availableActivities(): array
    {
        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            return [];
        }

        return Activity::query()
            ->where('entity_id', $tenantContext->id())
            ->whereIn('status', [
                ActivityStatus::Draft->value,
                ActivityStatus::Published->value,
            ])
            ->where(function (Builder $query): void {
                $query
                    ->where(
                        'booking_type',
                        '!=',
                        BookingType::SingleEvent->value,
                    )
                    ->orWhereDoesntHave(
                        'sessions',
                        fn (Builder $sessionsQuery) => $sessionsQuery
                            ->withTrashed(),
                    );
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(
                fn (Activity $activity): array => [
                    $activity->id => $activity->name_es,
                ],
            )
            ->all();
    }
}
