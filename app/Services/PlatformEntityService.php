<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\EntityStatus;
use App\Enums\PlanStatus;
use App\Enums\PreEntityStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Entity;
use App\Models\Plan;
use App\Models\PreEntity;
use App\Models\Subscription;
use App\Models\TicketType;
use App\Models\User;
use App\Notifications\PlatformEntityRegistered;
use App\Notifications\EntityOwnerAssignedNotification;
use App\Support\EntityData;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PlatformEntityService
{
    private const DEFAULT_LOGO = 'imagenes/entidades/logos/logo_default.webp';

    private const LOGO_DIRECTORY = 'imagenes/entidades/logos';

    public function create(array $data): Entity
    {
        Gate::authorize('create', Entity::class);

        $data = EntityData::normalize($data);

        $ownerUserId = (int) ($data['owner_user_id'] ?? 0);
        $subscriptionPlanId = (int) ($data['subscription_plan_id'] ?? 0);

        $subscriptionStatus = SubscriptionStatus::tryFrom(
            $data['subscription_status']
                ?? SubscriptionStatus::Active->value,
        );

        if ($subscriptionStatus === null) {
            throw ValidationException::withMessages([
                'subscription_status' =>
                    'Selecciona un estado de suscripción válido.',
            ]);
        }

        $owner = User::query()
            ->whereKey($ownerUserId)
            ->where('is_platform_admin', false)
            ->whereNull('deleted_at')
            ->first();

        if ($owner === null) {
            throw ValidationException::withMessages([
                'owner_user_id' =>
                    'Selecciona un usuario existente que no sea administrador de plataforma.',
            ]);
        }

        $plan = Plan::query()
            ->whereKey($subscriptionPlanId)
            ->where('status', PlanStatus::Active->value)
            ->first();

        if ($plan === null) {
            throw ValidationException::withMessages([
                'subscription_plan_id' =>
                    'Selecciona un plan disponible.',
            ]);
        }

        if ($this->isFreePlan($plan)) {
            $subscriptionStatus = SubscriptionStatus::Active;
        }

        unset(
            $data['owner_user_id'],
            $data['subscription_plan_id'],
            $data['subscription_status'],
        );

        return $this->createEntity(
            $data,
            $ownerUserId,
            $subscriptionPlanId,
            $subscriptionStatus,
        );
    }

    /**
     * Crea una entidad a partir de una solicitud aprobada.
     *
     * El logo de la solicitud no se comparte directamente con
     * la entidad. Se copia después de confirmar la transacción.
     */
    public function createFromPreEntity(
        PreEntity $preEntity,
        int $subscriptionPlanId,
    ): Entity {
        Gate::authorize('create', Entity::class);

        if (! in_array($preEntity->status, [
            PreEntityStatus::Pending,
            PreEntityStatus::NeedsInformation,
        ], true)) {
            throw ValidationException::withMessages([
                'status' =>
                    'La solicitud no está disponible para su aprobación.',
            ]);
        }

        $ownerUserId = (int) $preEntity->user_id;

        $owner = User::query()
            ->whereKey($ownerUserId)
            ->where('is_platform_admin', false)
            ->whereNull('deleted_at')
            ->first();

        if ($owner === null) {
            throw ValidationException::withMessages([
                'user_id' =>
                    'El usuario solicitante ya no está disponible para ser propietario.',
            ]);
        }

        $plan = Plan::query()
            ->whereKey($subscriptionPlanId)
            ->where('status', PlanStatus::Active->value)
            ->first();

        if ($plan === null) {
            throw ValidationException::withMessages([
                'subscription_plan_id' =>
                    'Selecciona un plan activo disponible para la entidad.',
            ]);
        }

        $sourceLogo = filled($preEntity->logo)
            ? $preEntity->logo
            : null;

        if (
            $sourceLogo !== null
            && ! Storage::disk('public')->exists($sourceLogo)
        ) {
            throw ValidationException::withMessages([
                'logo' =>
                    'No se encuentra el archivo del logo de la solicitud.',
            ]);
        }

        $data = EntityData::normalize([
            'name' => $preEntity->name,
            'legal_name' => $preEntity->legal_name,
            'tax_id' => $preEntity->tax_id,
            'email' => $preEntity->email,
            'phone' => $preEntity->phone,
            'website' => $preEntity->website,
            'logo' => self::DEFAULT_LOGO,
            'contact_person' => $preEntity->contact_person,
            'notes' => $preEntity->notes,
            'timezone' => $preEntity->timezone ?: 'Europe/Madrid',
        ]);

        $afterCreate = null;

        if ($sourceLogo !== null) {
            $afterCreate = function (Entity $entity) use (
                $sourceLogo,
            ): void {
                DB::afterCommit(function () use (
                    $entity,
                    $sourceLogo,
                ): void {
                    $this->copyPreEntityLogo(
                        $entity,
                        $sourceLogo,
                    );
                });
            };
        }

        $subscriptionStatus = SubscriptionStatus::Active;

        return $this->createEntity(
            $data,
            $ownerUserId,
            (int) $plan->id,
            $subscriptionStatus,
            $afterCreate,
        );
    }

    /**
     * Centraliza la creación de entidades tanto para el alta manual
     * como para la aprobación de solicitudes.
     */
    private function createEntity(
        array $data,
        int $ownerUserId,
        int $subscriptionPlanId,
        SubscriptionStatus $subscriptionStatus,
        ?Closure $afterCreate = null,
    ): Entity {
        $entity = DB::transaction(function () use (
            $data,
            $ownerUserId,
            $subscriptionPlanId,
            $subscriptionStatus,
        ): Entity {
            $owner = User::query()
                ->whereKey($ownerUserId)
                ->where('is_platform_admin', false)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if ($owner === null) {
                throw ValidationException::withMessages([
                    'owner_user_id' =>
                        'El propietario seleccionado ya no está disponible.',
                ]);
            }

            $data['slug'] = $this->generateUniqueSlug($data['name']);
            $data['status'] = EntityStatus::Inactive;

            $entity = Entity::query()->create($data);

            // Toda entidad comienza con su tipo de entrada gratuito.
            TicketType::query()->create([
                'entity_id' => $entity->id,
                'name_es' => 'Entrada gratuita',
                'name_en' => 'Free ticket',
                'description_es' => 'Entrada gratuita',
                'description_en' => 'Free ticket',
                'status' => ActiveStatus::Active->value,
                'sort_order' => 0,
                'is_nominative' => false,
                'is_transferable' => false,
            ]);

            $entity->users()->attach($owner->id, [
                'status' => ActiveStatus::Active->value,
            ]);

            $role = app(EntityOwnerRoleProvisioner::class)
                ->ensure($entity);

            app(AssignEntityRole::class)->handle(
                $owner,
                $entity,
                $role,
            );

            app(PlatformEntitySubscriptionService::class)->sync(
                $entity,
                $subscriptionPlanId,
                $subscriptionStatus,
            );

            $this->recalculateSubscriptionCalendar($entity);

            app(EntityStatusService::class)->synchronize($entity);

            return $entity->refresh();
        });

        if ($afterCreate !== null) {
            $afterCreate($entity);
        }

        $this->notifyEntityCreatedAfterCommit(
            $entity,
            $ownerUserId,
        );

        return $entity;
    }

    /**
     * Copia el logo de la solicitud a un archivo independiente
     * de la entidad.
     *
     * Se ejecuta después de confirmar la transacción de aprobación.
     * Si falla, la entidad conserva el logo predeterminado y el
     * archivo original de la solicitud permanece intacto.
     */
    private function copyPreEntityLogo(
        Entity $entity,
        string $sourceLogo,
    ): void {
        $disk = Storage::disk('public');

        $extension = pathinfo(
            $sourceLogo,
            PATHINFO_EXTENSION,
        );

        $extension = preg_match('/^[a-zA-Z0-9]{1,10}$/', $extension)
            ? strtolower($extension)
            : 'bin';

        $destination = self::LOGO_DIRECTORY
            . '/'
            . Str::uuid()
            . '.'
            . $extension;

        try {
            if (! $disk->copy($sourceLogo, $destination)) {
                throw new \RuntimeException(
                    'No se ha podido copiar el logo de la solicitud.',
                );
            }

            $updated = Entity::query()
                ->whereKey($entity->getKey())
                ->update([
                    'logo' => $destination,
                ]);

            if ($updated !== 1) {
                $disk->delete($destination);

                throw new \RuntimeException(
                    'No se ha podido actualizar el logo de la entidad.',
                );
            }
        } catch (Throwable $exception) {
            $disk->delete($destination);

            Log::warning(
                'No se ha podido copiar el logo de una solicitud a su entidad.',
                [
                    'pre_entity_logo' => $sourceLogo,
                    'entity_id' => $entity->getKey(),
                    'exception' => $exception->getMessage(),
                ],
            );
        }
    }


    /**
     * Envía las notificaciones únicamente después de confirmar
     * la transacción más externa.
     *
     * Los errores de correo no deben afectar a la creación
     * de la entidad, que ya se ha confirmado en base de datos.
     */
    private function notifyEntityCreatedAfterCommit(
        Entity $entity,
        int $ownerUserId,
    ): void {
        DB::afterCommit(function () use (
            $entity,
            $ownerUserId,
        ): void {
            try {
                $owner = User::query()
                    ->whereKey($ownerUserId)
                    ->whereNull('deleted_at')
                    ->first();

                if ($owner !== null) {
                    app(SafeNotificationSender::class)->sendTo(
                        $owner,
                        new EntityOwnerAssignedNotification($entity),
                        'platform_entity.owner_assigned',
                        [
                            'entity_id' => $entity->id,
                            'owner_user_id' => $ownerUserId,
                        ],
                    );
                }

                $platformAdmins = User::query()
                    ->where('is_platform_admin', true)
                    ->get();

                app(SafeNotificationSender::class)->sendToMany(
                    $platformAdmins,
                    new PlatformEntityRegistered(
                        entityId: $entity->id,
                        entityName: $entity->name,
                        entitySlug: $entity->slug,
                    ),
                    'platform_entity.registered.platform_admins',
                    [
                        'entity_id' => $entity->id,
                    ],
                );
            } catch (Throwable $exception) {
                Log::error(
                    'Se produjo un error al procesar las notificaciones de creación de entidad.',
                    [
                        'entity_id' => $entity->id,
                        'exception' => $exception->getMessage(),
                    ],
                );
            }
        });
    }


    public function update(Entity $entity, array $data): Entity
    {
        Gate::authorize('update', $entity);

        $data = EntityData::normalize($data);

        $blockRequested = filter_var(
            $data['block_entity'] ?? false,
            FILTER_VALIDATE_BOOLEAN,
        );

        unset($data['block_entity']);

        $subscriptionRequested =
            array_key_exists('subscription_plan_id', $data)
            || array_key_exists('subscription_status', $data);

        $subscription = app(EntityPlanService::class)
            ->latestSubscription($entity);

        $subscriptionPlanId = array_key_exists('subscription_plan_id', $data)
            ? (int) $data['subscription_plan_id']
            : $subscription?->plan_id;

        $subscriptionStatus = array_key_exists('subscription_status', $data)
            ? SubscriptionStatus::tryFrom($data['subscription_status'])
            : ($subscription?->status ?? SubscriptionStatus::Active);

        if (! $subscriptionStatus instanceof SubscriptionStatus) {
            throw ValidationException::withMessages([
                'subscription_status' =>
                    'Selecciona un estado de suscripción válido.',
            ]);
        }

        if ($subscriptionRequested) {
            $plan = Plan::query()
                ->whereKey($subscriptionPlanId)
                ->where('status', PlanStatus::Active->value)
                ->first();

            if ($plan === null) {
                throw ValidationException::withMessages([
                    'subscription_plan_id' =>
                        'Selecciona un plan disponible.',
                ]);
            }

            if ($this->isFreePlan($plan)) {
                $subscriptionStatus = SubscriptionStatus::Active;
            }
        }

        $oldLogo = $entity->logo;

        unset(
            $data['owner_user_id'],
            $data['slug'],
            $data['locale'],
            $data['subscription_plan_id'],
            $data['subscription_status'],
            $data['status'],
        );

        $updatedEntity = DB::transaction(function () use (
            $entity,
            $data,
            $subscriptionPlanId,
            $subscriptionStatus,
            $subscriptionRequested,
            $blockRequested,
        ): Entity {
            $entity = Entity::query()
                ->whereKey($entity->id)
                ->lockForUpdate()
                ->firstOrFail();

            $wasBlocked = $entity->status === EntityStatus::Blocked;

            $entity->fill($data);
            $entity->save();

            if ($subscriptionRequested) {
                app(PlatformEntitySubscriptionService::class)->sync(
                    $entity,
                    $subscriptionPlanId,
                    $subscriptionStatus,
                );
            }

            $this->recalculateSubscriptionCalendar($entity);

            $statusService = app(EntityStatusService::class);

            if ($blockRequested) {
                $statusService->applyRequestedStatus(
                    $entity,
                    EntityStatus::Blocked,
                );
            } elseif ($wasBlocked) {
                $entity->status = EntityStatus::Inactive;
                $entity->save();

                $statusService->synchronize($entity);
            } else {
                $statusService->synchronize($entity);
            }

            return $entity->refresh();
        });

        $newLogo = $updatedEntity->logo;

        if (
            filled($oldLogo)
            && $oldLogo !== $newLogo
            && $oldLogo !== self::DEFAULT_LOGO
        ) {
            Storage::disk('public')->delete($oldLogo);
        }

        return $updatedEntity;
    }

    private function recalculateSubscriptionCalendar(Entity $entity): void
    {
        $subscription = app(EntityPlanService::class)
            ->latestSubscription($entity);

        if (! $subscription instanceof Subscription) {
            return;
        }

        app(SubscriptionPaymentCalendarService::class)
            ->recalculateStatus($subscription);
    }

    private function isFreePlan(Plan $plan): bool
    {
        return (float) $plan->price_monthly === 0.0
            && (float) $plan->price_yearly === 0.0;
    }

    private function generateUniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'entity';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            Entity::withTrashed()
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
