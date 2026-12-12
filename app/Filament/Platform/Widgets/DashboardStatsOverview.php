<?php

namespace App\Filament\Platform\Widgets;

use App\Enums\ActivityStatus;
use App\Enums\BillingPeriod;
use App\Enums\EntityStatus;
use App\Enums\OrderStatus;
use App\Enums\SubscriptionStatus;
use App\Filament\Platform\Resources\Notifications\NotificationResource;
use App\Models\Activity;
use App\Models\Entity;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\DemoAccountLoginNotification;
use App\Notifications\PlatformActivityCreated;
use App\Notifications\PlatformEntityRegistered;
use App\Notifications\PlatformPreEntitySubmitted;
use App\Notifications\PlatformTicketPaymentReceived;
use App\Notifications\PlatformSubscriptionPaymentPending;
use App\Notifications\PlatformSubscriptionExpired;
use App\Notifications\PlatformUserRegistered;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $unreadAvisoNotifications = $this->getUnreadAvisoNotificationsCount();

        $unreadActionNotifications = $this->getUnreadActionNotificationsCount();

        $activeSubscriptions = Subscription::query()
            ->whereIn('subscriptions.status', [
                SubscriptionStatus::Active->value,
                SubscriptionStatus::PastDue->value,
            ]);

        $commissionPlanSubscriptions = (clone $activeSubscriptions)
            ->whereHas('plan', function ($query) {
                $query
                    ->where('price_monthly', 0)
                    ->where('price_yearly', 0)
                    ->where('commission_fixed_amount', '!=', 0);
            })
            ->count();

        $freePlanSubscriptions = (clone $activeSubscriptions)
            ->whereHas('plan', function ($query) {
                $query
                    ->where('price_monthly', 0)
                    ->where('price_yearly', 0);
            })
            ->count();

        $otherPlanSubscriptions = (clone $activeSubscriptions)
            ->whereHas('plan', function ($query) {
                $query->where(function ($query) {
                    $query
                        ->where('price_monthly', '!=', 0)
                        ->orWhere('price_yearly', '!=', 0);
                });
            })
            ->count();

        $previousMonth = now()->subMonth();
        $previousYear = $previousMonth->year;
        $previousMonthNumber = $previousMonth->month;

        $currentMonth = now();
        $currentYear = $currentMonth->year;
        $currentMonthNumber = $currentMonth->month;

        // Ingreso mensual previsto.
        $monthlySubscriptionRevenue = Subscription::query()
            ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->whereIn('subscriptions.status', [
                SubscriptionStatus::Active->value,
                SubscriptionStatus::PastDue->value,
            ])
            ->whereExists(function ($query) use (
                $previousYear,
                $previousMonthNumber,
            ) {
                $query
                    ->selectRaw('1')
                    ->from('subscription_monthly_payments as previous_payments')
                    ->whereColumn(
                        'previous_payments.subscription_id',
                        'subscriptions.id',
                    )
                    ->where('previous_payments.year', $previousYear)
                    ->where('previous_payments.month', $previousMonthNumber);
            })
            ->selectRaw(
                'COALESCE(SUM(
                    CASE
                        WHEN subscriptions.billing_period = ?
                            THEN plans.price_monthly
                        WHEN subscriptions.billing_period = ?
                            THEN plans.price_yearly / 12
                        ELSE 0
                    END
                ), 0) as total',
                [
                    BillingPeriod::Monthly->value,
                    BillingPeriod::Yearly->value,
                ],
            )
            ->value('total');

        // Ingreso mensual cobrado.
        $monthlySubscriptionRevenueCollected = Subscription::query()
            ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->whereExists(function ($query) use (
                $currentYear,
                $currentMonthNumber,
            ) {
                $query
                    ->selectRaw('1')
                    ->from('subscription_monthly_payments as current_payments')
                    ->whereColumn(
                        'current_payments.subscription_id',
                        'subscriptions.id',
                    )
                    ->where('current_payments.year', $currentYear)
                    ->where('current_payments.month', $currentMonthNumber);
            })
            ->selectRaw(
                'COALESCE(SUM(
                    CASE
                        WHEN subscriptions.billing_period = ?
                            THEN plans.price_monthly
                        WHEN subscriptions.billing_period = ?
                            THEN plans.price_yearly / 12
                        ELSE 0
                    END
                ), 0) as total',
                [
                    BillingPeriod::Monthly->value,
                    BillingPeriod::Yearly->value,
                ],
            )
            ->value('total');

        $guestBuyersCount = Order::query()
            ->from('orders as guest_orders')
            ->whereNull('guest_orders.user_id')
            ->whereNotNull('guest_orders.guest_email')
            ->whereRaw("TRIM(guest_orders.guest_email) <> ''")
            ->whereNotExists(function ($query) {
                $query
                    ->selectRaw('1')
                    ->from('users')
                    ->whereRaw(
                        'LOWER(TRIM(users.email)) = LOWER(TRIM(guest_orders.guest_email))',
                    );
            })
            ->selectRaw(
                'COUNT(DISTINCT LOWER(TRIM(guest_orders.guest_email))) as total',
            )
            ->value('total');

        $ticketCommissions = Order::query()
            ->where('status', OrderStatus::Paid->value)
            ->sum('platform_commission');

        return [
            Stat::make(
                'Notificaciones sin leer (Con aviso por email)',
                $unreadAvisoNotifications,
            )
                ->icon('heroicon-o-bell')
                ->extraAttributes([
                    'class' => $unreadAvisoNotifications > 0
                        ? 'platform-unread-notifications'
                        : 'platform-no-unread-notifications',
                ])
                ->url(NotificationResource::getUrl('index')),

            Stat::make(
                'Notificaciones sin leer (Acciones en la plataforma)',
                $unreadActionNotifications,
            )
                ->icon('heroicon-o-bell')
                ->extraAttributes([
                    'class' => $unreadActionNotifications > 0
                        ? 'platform-unread-notifications'
                        : 'platform-no-unread-notifications',
                ])
                ->url(NotificationResource::getUrl('index')),

            Stat::make('', '-'),

            Stat::make(
                'Usuarios registrados',
                User::query()->count(),
            ),

            Stat::make(
                'Compradores no registrados',
                (int) $guestBuyersCount,
            ),

            Stat::make('', '-'),

            Stat::make(
                'Entidades activas',
                Entity::query()
                    ->where('status', EntityStatus::Active->value)
                    ->count(),
            ),

            Stat::make(
                'Actividades publicadas',
                Activity::query()
                    ->where('status', ActivityStatus::Published->value)
                    ->count(),
            ),

            Stat::make(
                'Reservas gestionadas',
                Order::query()
                    ->where('status', OrderStatus::Paid->value)
                    ->count(),
            ),

            Stat::make(
                'Suscripciones activas a planes gratuitos',
                $freePlanSubscriptions,
            ),

            Stat::make(
                'Suscripciones activas a planes por comisión',
                $commissionPlanSubscriptions,
            ),

            Stat::make(
                'Suscripciones activas a planes de pago',
                $otherPlanSubscriptions,
            ),

            Stat::make('', '-'),

            Stat::make(
                'Comisiones recaudadas por comisión de reservas',
                number_format((float) $ticketCommissions, 2, ',', '.') . ' €',
            ),

            Stat::make(
                'Ingreso mensual previsto por suscripciones',
                number_format(
                    (float) $monthlySubscriptionRevenue,
                    2,
                    ',',
                    '.',
                ) . ' €',
            ),
        ];
    }

    private function getUnreadAvisoNotificationsCount(): int
    {
        return auth()->user()
            ->unreadNotifications()
            ->whereIn('type', [
                PlatformSubscriptionPaymentPending::class,
                PlatformSubscriptionExpired::class,
                PlatformPreEntitySubmitted::class,
                DemoAccountLoginNotification::class,
            ])
            ->count();
    }

    private function getUnreadActionNotificationsCount(): int
    {
        return auth()->user()
            ->unreadNotifications()
            ->whereIn('type', [
                PlatformEntityRegistered::class,
                PlatformActivityCreated::class,
                PlatformUserRegistered::class,
                PlatformTicketPaymentReceived::class,
            ])
            ->count();
    }
}
