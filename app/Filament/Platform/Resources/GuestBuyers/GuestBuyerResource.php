<?php

namespace App\Filament\Platform\Resources\GuestBuyers;

use App\Filament\Platform\Resources\GuestBuyers\Pages\ListGuestBuyers;
use App\Filament\Platform\Resources\GuestBuyers\Pages\ViewGuestBuyer;
use App\Filament\Platform\Resources\GuestBuyers\Schemas\GuestBuyerInfolist;
use App\Filament\Platform\Resources\GuestBuyers\Tables\GuestBuyersTable;
use App\Models\Order;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class GuestBuyerResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $recordTitleAttribute = 'guest_email';

    protected static ?string $modelLabel = 'Comprador no registrado';

    protected static ?string $pluralModelLabel = 'Compradores no registrados';

    protected static UnitEnum|string|null $navigationGroup = 'Usuarios';

    protected static ?string $navigationLabel = 'Compradores no registrados';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function infolist(Schema $schema): Schema
    {
        return GuestBuyerInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GuestBuyersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGuestBuyers::route('/'),
            'view' => ViewGuestBuyer::route('/{record}'),
        ];
    }

    /**
     * Platform admins may access the guest-buyer resource.
     */
    public static function canAccess(): bool
    {
        return static::isPlatformAdmin();
    }

    /**
     * Explicitly allow platform admins to list guest buyers, overriding
     * any more restrictive Order::viewAny() policy for this resource.
     */
    public static function getViewAnyAuthorizationResponse(): Response
    {
        return static::isPlatformAdmin()
            ? Response::allow()
            : parent::getViewAnyAuthorizationResponse();
    }

    /**
     * Explicitly allow platform admins to view a guest-buyer record,
     * overriding any more restrictive Order::view() policy for this resource.
     */
    public static function getViewAuthorizationResponse(Model $record): Response
    {
        return static::isPlatformAdmin()
            ? Response::allow()
            : parent::getViewAuthorizationResponse($record);
    }

    public static function canView(Model $record): bool
    {
        return static::isPlatformAdmin();
    }

    // This resource is read-only: no creation, modification or deletion.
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

    public static function getCreateAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function getEditAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function getForceDeleteAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getForceDeleteAnyAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function getRestoreAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getRestoreAnyAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function getReplicateAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getReorderAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    private static function isPlatformAdmin(): bool
    {
        return filter_var(
            auth()->user()?->is_platform_admin,
            FILTER_VALIDATE_BOOLEAN,
        );
    }

    /**
     * Return only the latest guest order for each email address, excluding
     * orders whose email belongs to a registered user.
     */
    public static function getEloquentQuery(): Builder
    {
        $registeredUsersTable = 'users';

        $latestGuestOrderIds = Order::query()
            ->from('orders as guest_orders')
            ->selectRaw('MAX(guest_orders.id)')
            ->whereNull('guest_orders.user_id')
            ->whereNotNull('guest_orders.guest_email')
            ->whereRaw("TRIM(guest_orders.guest_email) <> ''")
            ->whereNotExists(function ($query) use ($registeredUsersTable): void {
                $query
                    ->selectRaw('1')
                    ->from($registeredUsersTable)
                    ->whereRaw(
                        "LOWER(TRIM({$registeredUsersTable}.email)) = LOWER(TRIM(guest_orders.guest_email))"
                    );
            })
            ->groupByRaw('LOWER(TRIM(guest_orders.guest_email))');

        return parent::getEloquentQuery()
            ->whereNull('orders.user_id')
            ->whereNotNull('orders.guest_email')
            ->whereRaw("TRIM(orders.guest_email) <> ''")
            ->whereNotExists(function ($query) use ($registeredUsersTable): void {
                $query
                    ->selectRaw('1')
                    ->from($registeredUsersTable)
                    ->whereRaw(
                        "LOWER(TRIM({$registeredUsersTable}.email)) = LOWER(TRIM(orders.guest_email))"
                    );
            })
            ->whereIn('orders.id', $latestGuestOrderIds);
    }
}
