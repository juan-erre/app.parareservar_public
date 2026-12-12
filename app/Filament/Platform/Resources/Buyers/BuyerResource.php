<?php

namespace App\Filament\Platform\Resources\Buyers;

use App\Filament\Platform\Resources\Buyers\Pages\CreateBuyer;
use App\Filament\Platform\Resources\Buyers\Pages\EditBuyer;
use App\Filament\Platform\Resources\Buyers\Pages\ListBuyers;
use App\Filament\Platform\Resources\Buyers\Pages\ViewBuyer;
use App\Filament\Platform\Resources\Buyers\Schemas\BuyerForm;
use App\Filament\Platform\Resources\Buyers\Schemas\BuyerInfolist;
use App\Filament\Platform\Resources\Buyers\Tables\BuyersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class BuyerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $recordTitleAttribute = 'email';

    protected static ?string $modelLabel = 'Usuario';

    protected static ?string $pluralModelLabel = 'Usuarios';

    protected static UnitEnum|string|null $navigationGroup = 'Usuarios';

    protected static ?string $navigationLabel = 'Usuarios';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    public static function form(Schema $schema): Schema
    {
        return BuyerForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BuyerInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BuyersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('users.is_platform_admin', false)
            ->whereDoesntHave('entities');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBuyers::route('/'),
            'create' => Pages\CreateBuyer::route('/create'),
            'view' => Pages\ViewBuyer::route('/{record}'),
            'edit' => Pages\EditBuyer::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create', User::class) ?? false;
    }

    public static function canDelete($record): bool
    {
        return $record instanceof User
            && ! $record->entities()->exists()
            && (auth()->user()?->can('delete', $record) ?? false);
    }

    public static function canEdit($record): bool
    {
        return $record instanceof User
            && ! $record->entities()->exists()
            && (auth()->user()?->can('update', $record) ?? false);
    }
}
