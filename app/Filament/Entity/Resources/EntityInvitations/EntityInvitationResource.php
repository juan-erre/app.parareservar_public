<?php

namespace App\Filament\Entity\Resources\EntityInvitations;

use App\Filament\Entity\Resources\EntityInvitations\Pages\CreateEntityInvitation;
use App\Filament\Entity\Resources\EntityInvitations\Pages\ListEntityInvitations;
use App\Filament\Entity\Resources\EntityInvitations\Schemas\EntityInvitationForm;
use App\Filament\Entity\Resources\EntityInvitations\Tables\EntityInvitationsTable;
use App\Filament\Entity\Resources\TenantResource;
use App\Models\EntityInvitation;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use BackedEnum;
use UnitEnum;

class EntityInvitationResource extends TenantResource
{
    protected static ?string $model = EntityInvitation::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'Incorporar miembros por invitación';

    protected static ?string $modelLabel = 'invitación';

    protected static ?string $pluralModelLabel = 'Invitaciones';

    protected static UnitEnum|string|null $navigationGroup = 'Miembros';

    protected static ?int $navigationSort = 11;

    public static function canViewAny(): bool
    {
        return Gate::allows('viewAny', EntityInvitation::class);
    }

    public static function canCreate(): bool
    {
        return Gate::allows('create', EntityInvitation::class);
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
            'create' => CreateEntityInvitation::route('/create'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['entity', 'inviter']);
    }
}
