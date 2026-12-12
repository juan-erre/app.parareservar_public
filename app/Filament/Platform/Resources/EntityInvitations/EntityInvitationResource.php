<?php

namespace App\Filament\Platform\Resources\EntityInvitations;

use App\Filament\Platform\Resources\EntityInvitations\Pages\ListEntityInvitations;
use App\Filament\Platform\Resources\EntityInvitations\Tables\EntityInvitationsTable;
use App\Models\EntityInvitation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class EntityInvitationResource extends Resource
{
    protected static ?string $model = EntityInvitation::class;

    protected static ?string $recordTitleAttribute = 'email';

    protected static ?string $modelLabel = 'invitación';

    protected static ?string $pluralModelLabel = 'invitaciones de entidades';

    protected static UnitEnum|string|null $navigationGroup = 'Usuarios';

    protected static ?string $navigationLabel = 'Invitaciones de entidades';

    protected static ?int $navigationSort = 21;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedEnvelope;

    public static function canAccess(): bool
    {
        return auth()->user()?->is_platform_admin === true;
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return EntityInvitationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EntityInvitationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEntityInvitations::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['entity', 'inviter']);
    }
}