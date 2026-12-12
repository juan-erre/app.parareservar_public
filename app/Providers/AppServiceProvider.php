<?php

namespace App\Providers;

use App\Enums\PermissionName;
use App\Http\Controllers\Api\V1\PaymentWebhookController;
use App\Models\ActivityCategory;
use App\Models\Entity;
use App\Models\EntityInvitation;
use App\Models\EntitySetting;
use App\Models\EntityUser;
use App\Models\FeeType;
use App\Models\LegalDocument;
use App\Models\Order;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\SessionTicketType;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\TicketTransfer;
use App\Models\TicketType;
use App\Models\TicketValidationDevice;
use App\Models\User;
use App\Models\UserConsent;
use App\Models\Venue;
use App\Models\VenueSection;
use App\Observers\UserObserver;
use App\Policies\ActivityCategoryPolicy;
use App\Policies\EntityInvitationPolicy;
use App\Policies\EntityPolicy;
use App\Policies\EntitySettingPolicy;
use App\Policies\EntityUserPolicy;
use App\Policies\FeeTypePolicy;
use App\Policies\LegalDocumentPolicy;
use App\Policies\OrderPolicy;
use App\Policies\RefundPolicy;
use App\Policies\ReservationPolicy;
use App\Policies\SeatPolicy;
use App\Policies\SessionTicketTypePolicy;
use App\Policies\SubscriptionPolicy;
use App\Policies\TicketPolicy;
use App\Policies\TicketTransferPolicy;
use App\Policies\TicketTypePolicy;
use App\Policies\TicketValidationDevicePolicy;
use App\Policies\UserConsentPolicy;
use App\Policies\UserPolicy;
use App\Policies\VenuePolicy;
use App\Policies\VenueSectionPolicy;
use App\Services\PaymentProviderRegistry;
use App\Services\PaymentWebhookProviderRegistry;
use App\Tenancy\TenantContext;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use App\Filament\Auth\LoginResponse;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);

        $this->app->singleton(
            PaymentProviderRegistry::class,
            fn () => new PaymentProviderRegistry(),
        );

        $this->app->singleton(
            PaymentWebhookProviderRegistry::class,
            fn () => new PaymentWebhookProviderRegistry(),
        );

        $this->app->singleton(
            LoginResponseContract::class,
            fn () => new LoginResponse(),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Proteger el endpoint de autenticación frente a fuerza bruta.
        RateLimiter::for('api-login', function (Request $request) {
            $email = mb_strtolower(
                trim($request->input('email', '')),
            );

            return Limit::perMinute(10)->by(
                Str::transliterate($email) . '|' . $request->ip(),
            );
        });

        // Autorización general para platform_admin.
        Gate::define(
            'platform-admin',
            fn (User $user): bool => $user->is_platform_admin,
        );

        Gate::define(
            'update-entity-profile',
            [\App\Policies\EntityProfilePolicy::class, 'update'],
        );

        /*
         * Modo de solo lectura para platform_admin en el panel entity.
         *
         * Esta regla solo se aplica cuando el usuario está dentro
         * del panel de entidad. En el panel platform se mantienen
         * las autorizaciones administrativas habituales.
         */
        Gate::before(function (
            User $user,
            string $ability,
            array $arguments,
        ): ?bool {
            if (
                ! $user->is_platform_admin
                || Filament::getCurrentPanel()?->getId() !== 'entity'
            ) {
                return null;
            }

            $tenantContext = app(TenantContext::class);

            if (! $tenantContext->has()) {
                return false;
            }

            if ($ability === 'viewAny') {
                return true;
            }

            if ($ability === 'view') {
                $record = $arguments[0] ?? null;

                // La entidad activa puede consultarse a sí misma.
                if ($record instanceof Entity) {
                    return (int) $record->getKey()
                        === $tenantContext->id();
                }

                // Los demás registros deben pertenecer
                // directamente a la entidad activa.
                if ($record instanceof EloquentModel) {
                    $recordEntityId = $record->getAttribute(
                        'entity_id',
                    );

                    return $recordEntityId !== null
                        && (int) $recordEntityId
                            === $tenantContext->id();
                }

                return false;
            }

            // Denegar cualquier otra autorización en el panel entity.
            return false;
        });

        // Registro de policies.
        Gate::policy(
            TicketValidationDevice::class,
            TicketValidationDevicePolicy::class,
        );

        Gate::policy(
            Ticket::class,
            TicketPolicy::class,
        );

        Gate::policy(
            TicketTransfer::class,
            TicketTransferPolicy::class,
        );

        Gate::policy(
            EntitySetting::class,
            EntitySettingPolicy::class,
        );

        Gate::policy(
            EntityUser::class,
            EntityUserPolicy::class,
        );

        Gate::policy(
            Venue::class,
            VenuePolicy::class,
        );

        Gate::policy(
            VenueSection::class,
            VenueSectionPolicy::class,
        );

        Gate::policy(
            Seat::class,
            SeatPolicy::class,
        );

        Gate::policy(
            ActivityCategory::class,
            ActivityCategoryPolicy::class,
        );

        Gate::policy(
            TicketType::class,
            TicketTypePolicy::class,
        );

        Gate::policy(
            SessionTicketType::class,
            SessionTicketTypePolicy::class,
        );

        Gate::policy(
            Reservation::class,
            ReservationPolicy::class,
        );

        Gate::policy(
            Order::class,
            OrderPolicy::class,
        );

        Gate::policy(
            Refund::class,
            RefundPolicy::class,
        );

        Gate::policy(
            FeeType::class,
            FeeTypePolicy::class,
        );

        Gate::policy(
            Subscription::class,
            SubscriptionPolicy::class,
        );

        Gate::policy(
            LegalDocument::class,
            LegalDocumentPolicy::class,
        );

        Gate::policy(
            UserConsent::class,
            UserConsentPolicy::class,
        );

        Gate::policy(
            EntityInvitation::class,
            EntityInvitationPolicy::class,
        );

        Gate::policy(
            User::class,
            UserPolicy::class,
        );

        Gate::policy(
            Entity::class,
            EntityPolicy::class,
        );

        User::observe(UserObserver::class);
    }
}
