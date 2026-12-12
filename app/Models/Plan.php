<?php

namespace App\Models;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

// Modelo que representa los planes de suscripción comerciales de la plataforma SaaS y encapsula tanto su estructura de datos como reglas de negocio críticas ejecutadas automáticamente a través de eventos del ciclo de vida del modelo.
class Plan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description_es',
        'description_en',
        'price_monthly',
        'price_yearly',
        'commission_fixed_amount',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => PlanStatus::class,
            'price_monthly' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'commission_fixed_amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    private const DEFAULT_FEATURES = [
        'ticket_transfers',
        'ticket_validation',
        'custom_branding',
        'reminder_automation',
        'advanced_reports',
    ];

    public function limits(): HasMany
    {
        return $this->hasMany(PlanLimit::class);
    }

    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function commissionTiers(): HasMany
    {
        return $this->hasMany(PlanCommissionTier::class)
            ->orderBy('min_pvp');
    }

    protected static function booted(): void
    {
        // Creación automática de características y límite de actividades.
        static::created(function (Plan $plan): void {
            foreach (self::DEFAULT_FEATURES as $code) {
                $plan->features()->create([
                    'code' => $code,
                    'enabled' => true,
                ]);
            }

            $plan->limits()->firstOrCreate(
                ['code' => 'activities'],
                ['value' => null],
            );
        });

        // No permitir desactivar planes con suscripciones no canceladas.
        static::updating(function (Plan $plan): void {
            $isChangingToInactive =
                $plan->isDirty('status')
                && $plan->status === PlanStatus::Inactive;

            $wasActiveOrRetired = in_array(
                $plan->getRawOriginal('status'),
                [
                    PlanStatus::Active->value,
                    PlanStatus::Retired->value,
                ],
                true,
            );

            if (
                $isChangingToInactive
                && $wasActiveOrRetired
                && $plan->subscriptions()
                    ->where('status', '!=', SubscriptionStatus::Cancelled->value)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'status' => 'No se puede desactivar un plan que tiene suscripciones que no están canceladas.',
                ]);
            }
        });

        // Solo permitir eliminar planes inactivos.
        static::deleting(function (Plan $plan): void {
            if ($plan->status !== PlanStatus::Inactive) {
                throw ValidationException::withMessages([
                    'status' => 'Solo se pueden eliminar planes en estado inactivo.',
                ]);
            }

            // Eliminar los límites del plan.
            $plan->limits()->delete();

            // Eliminar las características del plan.
            $plan->features()->delete();
        });
    }
}
