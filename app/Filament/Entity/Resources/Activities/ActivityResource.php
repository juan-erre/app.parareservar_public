<?php

namespace App\Filament\Entity\Resources\Activities;

use App\Filament\Entity\Resources\Activities\Pages\CreateActivity;
use App\Filament\Entity\Resources\Activities\Pages\EditActivity;
use App\Filament\Entity\Resources\Activities\Pages\ListActivities;
use App\Filament\Entity\Resources\Activities\Pages\ViewActivity;
use App\Filament\Entity\Resources\Activities\Schemas\ActivityForm;
use App\Filament\Entity\Resources\Activities\Schemas\ActivityInfolist;
use App\Filament\Entity\Resources\Activities\Tables\ActivitiesTable;
use App\Models\Activity;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Entity\Resources\TenantResource;
use UnitEnum;

class ActivityResource extends TenantResource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Actividades';

    protected static UnitEnum|string|null $navigationGroup = 'Configuración de actividades';

    protected static ?string $modelLabel = 'Actividad';

    protected static ?string $pluralModelLabel = 'Actividades';

    protected static ?string $navigationLabel = 'Actividades';

    protected static ?int $navigationSort = 31;

    public static function form(Schema $schema): Schema
    {
        return ActivityForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ActivityInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivitiesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
            'create' => CreateActivity::route('/create'),
            'view' => ViewActivity::route('/{record}'),
            'edit' => EditActivity::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount([
                'tickets as sold_tickets_count' => function (
                    Builder $query
                ): void {
                    $query
                        ->whereNull('cancelled_at')
                        ->whereNull('refunded_at');
                },
            ]);
    }
}
