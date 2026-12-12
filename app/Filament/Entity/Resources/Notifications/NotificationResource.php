<?php

namespace App\Filament\Entity\Resources\Notifications;

use App\Filament\Entity\Resources\Notifications\Pages\ListNotifications;
use App\Filament\Entity\Resources\Notifications\Pages\ViewNotification;
use App\Filament\Entity\Resources\Notifications\Schemas\NotificationInfolist;
use App\Filament\Entity\Resources\Notifications\Tables\NotificationsTable;
use App\Models\User;
use App\Notifications\EntityInvitationAccepted;
use App\Notifications\EntityReservationCompleted;
use App\Notifications\EntitySubscriptionExpired;
use App\Notifications\EntitySubscriptionPaymentPending;
use App\Notifications\EntityTicketPaymentReceived;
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

    protected static ?string $pluralModelLabel = 'notificaciones';

    protected static ?int $navigationSort = 90;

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

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user?->getAuthIdentifier() ?? 0)
            ->whereIn('type', [
                EntityTicketPaymentReceived::class,
                EntitySubscriptionPaymentPending::class,
                EntitySubscriptionExpired::class,
                EntityInvitationAccepted::class,
                EntityReservationCompleted::class,
            ]);
    }

    public static function canAccess(): bool
    {
        return auth()->check()
            && parent::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
