<?php

namespace App\Filament\Entity\Resources\ActivitySessions;

use App\Enums\ActivityStatus;
use App\Filament\Entity\Resources\ActivitySessions\Pages\CreateActivitySession;
use App\Filament\Entity\Resources\ActivitySessions\Pages\EditActivitySession;
use App\Filament\Entity\Resources\ActivitySessions\Pages\ListActivitySessions;
use App\Filament\Entity\Resources\ActivitySessions\Pages\ViewActivitySession;
use App\Filament\Entity\Resources\ActivitySessions\Schemas\ActivitySessionForm;
use App\Filament\Entity\Resources\ActivitySessions\Tables\ActivitySessionsTable;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Tenancy\TenantContext;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ActivitySessionResource extends Resource
{
    protected static ?string $model = ActivitySession::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedCalendarDays;

    protected static UnitEnum|string|null $navigationGroup =
        'Configuración de actividades';

    protected static ?string $navigationLabel =
        'Sesiones de las actividades';

    protected static ?string $modelLabel = 'sesión';

    protected static ?string $pluralModelLabel = 'sesiones';

    protected static ?int $navigationSort = 32;

    public static function form(Schema $schema): Schema
    {
        return ActivitySessionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivitySessionsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $tenantContext = app(TenantContext::class);

        $query = parent::getEloquentQuery();

        if (! $tenantContext->has()) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->whereHas(
                'activity',
                function (Builder $activityQuery) use (
                    $tenantContext,
                ): void {
                    $activityQuery
                        ->where('entity_id', $tenantContext->id())
                        ->whereIn('status', [
                            ActivityStatus::Draft->value,
                            ActivityStatus::Published->value,
                        ]);
                },
            )
            ->with('activity')
            ->orderBy(
                Activity::query()
                    ->select('created_at')
                    ->whereColumn(
                        'activities.id',
                        'activity_sessions.activity_id',
                    ),
            )
            ->orderBy('activity_sessions.activity_id')
            ->orderBy('activity_sessions.starts_at')
            ->orderBy('activity_sessions.id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivitySessions::route('/'),
            'create' => CreateActivitySession::route('/crear'),
            'view' => ViewActivitySession::route('/{record}'),
            'edit' => EditActivitySession::route('/{record}/editar'),
        ];
    }
}
