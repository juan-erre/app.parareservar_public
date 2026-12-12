<?php

namespace App\Filament\Entity\Resources\EntityMembers;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Filament\Entity\Resources\EntityMembers\Pages\EditEntityMember;
use App\Filament\Entity\Resources\EntityMembers\Pages\ListEntityMembers;
use App\Filament\Entity\Resources\EntityMembers\Schemas\EntityMemberForm;
use App\Filament\Entity\Resources\EntityMembers\Tables\EntityMembersTable;
use App\Filament\Entity\Resources\TenantResource;
use App\Models\EntityUser;
use App\Models\User;
use App\Services\EntityMemberService;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use BackedEnum;
use App\Filament\Entity\Resources\EntityMembers\Pages\ViewEntityMember;
use App\Filament\Entity\Resources\EntityMembers\Schemas\EntityMemberInfo;
use UnitEnum;

class EntityMemberResource extends TenantResource
{
    protected static ?string $model = EntityUser::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Miembros de la entidad';

    protected static ?string $modelLabel = 'miembro';

    protected static ?string $pluralModelLabel = 'miembros de la entidad';

    protected static UnitEnum|string|null $navigationGroup = 'Miembros';

    protected static ?int $navigationSort = 10;

    public static function canViewAny(): bool
    {
        return Gate::allows('viewAny', EntityUser::class);
    }

    public static function canEdit($record): bool
    {
        return Gate::allows('update', $record);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EntityMemberInfo::configure($schema);
    }

    public static function form(Schema $schema): Schema
    {
        return EntityMemberForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EntityMembersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEntityMembers::route('/'),
            'view' => ViewEntityMember::route('/{record}'),
            'edit' => EditEntityMember::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user');
    }

    public static function canChangeRole(EntityUser $record): bool
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return false;
        }

        $service = app(EntityMemberService::class);

        if ($service->userHasRole(
            $record->user,
            $record->entity_id,
            RoleName::Owner,
        )) {
            return false;
        }

        if ($service->userHasRole(
            $record->user,
            $record->entity_id,
            RoleName::Admin,
        )) {
            return $actor->is_platform_admin
                || $service->userHasRole(
                    $actor,
                    $record->entity_id,
                    RoleName::Owner,
                );
        }

        return $actor->is_platform_admin
            || $actor->can(PermissionName::UsersManage->value);
    }

    public static function canChangeMembershipStatus(
        EntityUser $record,
    ): bool {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return false;
        }

        $service = app(EntityMemberService::class);

        // La membresía del owner nunca se puede modificar.
        if ($service->userHasRole(
            $record->user,
            $record->entity_id,
            RoleName::Owner,
        )) {
            return false;
        }

        // El estado de un admin solo lo pueden cambiar
        // el owner de esta entidad o platform_admin.
        if ($service->userHasRole(
            $record->user,
            $record->entity_id,
            RoleName::Admin,
        )) {
            return $actor->is_platform_admin
                || $service->userHasRole(
                    $actor,
                    $record->entity_id,
                    RoleName::Owner,
                );
        }

        return $actor->is_platform_admin
            || $actor->can(PermissionName::UsersManage->value);
    }
}
