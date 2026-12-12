<?php

namespace App\Filament\Platform\Resources\Notifications;

use App\Filament\Platform\Resources\Notifications\Pages\ListNotifications;
use App\Filament\Platform\Resources\Notifications\Pages\ViewNotification;
use App\Filament\Platform\Resources\Notifications\Schemas\NotificationInfolist;
use App\Filament\Platform\Resources\Notifications\Tables\NotificationsTable;
use App\Models\User;
use App\Notifications\DemoAccountLoginNotification;
use App\Notifications\PlatformActivityCreated;
use App\Notifications\PlatformEntityRegistered;
use App\Notifications\PlatformPreEntitySubmitted;
use App\Notifications\PlatformSubscriptionExpired;
use App\Notifications\PlatformSubscriptionPaymentPending;
use App\Notifications\PlatformTicketPaymentReceived;
use App\Notifications\PlatformUserRegistered;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use UnitEnum;

class NotificationResource extends Resource
{
    protected static ?string $model = DatabaseNotification::class;

    protected static ?string $recordTitleAttribute = 'id';

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedBell;

    protected static string|UnitEnum|null $navigationGroup = 'Notificaciones';

    protected static ?string $navigationLabel = 'Gestión de notificaciones';

    protected static ?string $modelLabel = 'notificación';

    protected static ?int $navigationSort = 60;

    protected static ?string $pluralModelLabel = 'notificaciones';

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function infolist(Schema $schema): Schema
    {
        return NotificationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NotificationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotifications::route('/'),
            'view' => ViewNotification::route('/{record}'),
        ];
    }

    /**
     * Muestra las notificaciones pertenecientes a los administradores
     * de plataforma y correspondientes a los eventos admitidos.
     */
    public static function getEloquentQuery(): Builder
    {
        $platformAdminIds = User::query()
            ->where('is_platform_admin', true)
            ->select('id');

        return parent::getEloquentQuery()
            ->where('notifiable_type', User::class)
            ->whereIn('notifiable_id', $platformAdminIds)
            ->whereIn('type', [
                PlatformEntityRegistered::class,
                PlatformPreEntitySubmitted::class,
                DemoAccountLoginNotification::class,
                PlatformActivityCreated::class,
                PlatformTicketPaymentReceived::class,
                PlatformSubscriptionPaymentPending::class,
                PlatformSubscriptionExpired::class,
                PlatformUserRegistered::class,
            ]);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->is_platform_admin === true;
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
