<?php

namespace App\Filament\Entity\Pages;

use App\Models\User;
use App\Notifications\EntityInvitationAccepted;
use App\Notifications\EntityReservationCompleted;
use App\Notifications\EntitySubscriptionExpired;
use App\Notifications\EntitySubscriptionPaymentPending;
use App\Notifications\EntityTicketPaymentReceived;
use App\Services\AccessibleEntityService;
use App\Tenancy\TenantContext;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Notifications\DatabaseNotification;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-chart-bar-square';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        // El administrador de plataforma puede consultar el dashboard.
        if ($user->is_platform_admin) {
            return true;
        }

        // Los usuarios normales mantienen su comprobación habitual.
        return app(AccessibleEntityService::class)
            ->queryFor($user)
            ->exists();
    }

    public function getColumns(): int|array
    {
        return 1;
    }

    public function getUnreadEntityNotificationsCount(): int
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return 0;
        }

        return DatabaseNotification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->getKey())
            ->whereNull('read_at')
            ->whereIn('type', [
                EntityTicketPaymentReceived::class,
                EntitySubscriptionPaymentPending::class,
                EntitySubscriptionExpired::class,
                EntityInvitationAccepted::class,
                EntityReservationCompleted::class,
            ])
            ->count();
    }

    /**
     * Devuelve el número total de reservas de la entidad activa.
     */
    public function getReservationsCount(): int
    {
        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            return 0;
        }

        return $tenantContext->entity()
            ->reservations()
            ->count();
    }

    public function getNotificationsUrl(): string
    {
        return \App\Filament\Entity\Resources\Notifications\NotificationResource::getUrl(
            panel: 'entity',
        );
    }

    public function getView(): string
    {
        return 'filament.entity.pages.dashboard';
    }
}
