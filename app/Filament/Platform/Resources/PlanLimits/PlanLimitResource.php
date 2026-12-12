<?php

namespace App\Filament\Platform\Resources\PlanLimits;

use App\Filament\Platform\Resources\PlanLimits\Pages\CreatePlanLimit;
use App\Filament\Platform\Resources\PlanLimits\Pages\EditPlanLimit;
use App\Filament\Platform\Resources\PlanLimits\Pages\ListPlanLimits;
use App\Filament\Platform\Resources\PlanLimits\Pages\ViewPlanLimit;
use App\Filament\Platform\Resources\PlanLimits\Schemas\PlanLimitForm;
use App\Filament\Platform\Resources\PlanLimits\Schemas\PlanLimitInfolist;
use App\Filament\Platform\Resources\PlanLimits\Tables\PlanLimitsTable;
use App\Models\PlanLimit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PlanLimitResource extends Resource
{
    protected static ?string $model = PlanLimit::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $modelLabel = 'Límite del plan';

    protected static ?string $pluralModelLabel = 'Límites de planes';

    protected static UnitEnum|string|null $navigationGroup = 'Planes del SaaS';

    protected static ?string $navigationLabel = 'Límites';

    protected static ?int $navigationSort = 32;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    public static function getBreadcrumb(): string
    {
        return 'Límites';
    }

    public static function form(Schema $schema): Schema
    {
        return PlanLimitForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PlanLimitInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanLimitsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanLimits::route('/'),
            'view' => ViewPlanLimit::route('/{record}'),
            'edit' => EditPlanLimit::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}