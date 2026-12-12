<?php

namespace App\Filament\Entity\Resources\Entities;

use App\Filament\Entity\Resources\Entities\Pages\EditEntity;
use App\Filament\Entity\Resources\Entities\Pages\ListEntities;
use App\Filament\Entity\Resources\Entities\Pages\ViewEntity;
use App\Filament\Entity\Resources\Entities\Schemas\EntityForm;
use App\Filament\Entity\Resources\Entities\Schemas\EntityInfolist;
use App\Models\Entity;
use App\Models\User;
use App\Tenancy\TenantContext;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EntityResource extends Resource
{
    protected static ?string $model = Entity::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\UnitEnum|null $navigationGroup = 'Gestión de la entidad';

    protected static ?string $navigationLabel = 'Datos y suscripción SaaS';

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return EntityForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EntityInfolist::configure($schema);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereKey($tenantContext->id());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEntities::route('/'),
            'view' => ViewEntity::route('/{record}'),
            'edit' => EditEntity::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $tenantContext = app(TenantContext::class);
        $actor = auth()->user();

        if (! $tenantContext->has() || ! $actor instanceof User) {
            return false;
        }

        if ($actor->is_platform_admin) {
            return true;
        }

        return $actor->can('settings.view');
    }

    public static function canView(Model $record): bool
    {
        $tenantContext = app(TenantContext::class);
        $actor = auth()->user();

        if (
            ! $tenantContext->has()
            || ! $actor instanceof User
            || (int) $record->getKey() !== $tenantContext->id()
        ) {
            return false;
        }

        if ($actor->is_platform_admin) {
            return true;
        }

        return $actor->can('settings.view');
    }

    public static function canEdit(Model $record): bool
    {
        $tenantContext = app(TenantContext::class);
        $actor = auth()->user();

        if (
            ! $tenantContext->has()
            || ! $actor instanceof User
            || $actor->is_platform_admin
            || (int) $record->getKey() !== $tenantContext->id()
        ) {
            return false;
        }

        return $actor->can('update-entity-profile', $record);
    }

    public static function getIndexUrl(
        array $parameters = [],
        bool $isAbsolute = true,
        ?string $panel = null,
        ?Model $tenant = null,
        bool $shouldGuessMissingParameters = false,
    ): string {
        $tenantContext = app(TenantContext::class);

        abort_unless($tenantContext->has(), 403);

        return static::getUrl(
            'view',
            ['record' => $tenantContext->id()],
            $isAbsolute,
            $panel,
            $tenant,
            $shouldGuessMissingParameters,
        );
    }
}
