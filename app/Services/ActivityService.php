<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\ActivitySessionStatus;
use App\Enums\ActivityStatus;
use App\Enums\BookingType;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\ActivitySession;
use App\Models\Entity;
use App\Models\User;
use App\Notifications\PlatformActivityCreated;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ActivityService
{
    private const DEFAULT_IMAGE =
        'imagenes/entidades/carteles/cartel_default.webp';

    private const IMAGE_DIRECTORY =
        'imagenes/entidades/carteles';

    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly EntityPlanService $entityPlanService,
    ) {
    }

    public function create(array $data): Activity
    {
        return DB::transaction(function () use ($data): Activity {
            $categoryIds = $data['category_ids'] ?? [];

            $this->removeManagedFields($data);

            $this->validateCategories($categoryIds);
            $this->ensureActivityLimit();

            if (blank($data['image'] ?? null)) {
                $data['image'] = self::DEFAULT_IMAGE;
            }

            $entityId = $this->tenantContext->id();

            $nameEs = trim($data['name_es']);

            $bookingType = $this->resolveBookingType(
                $data['booking_type'] ?? BookingType::Session,
            );

            $status = $this->resolveActivityStatus(
                $data['status'] ?? ActivityStatus::Draft,
            );

            if ($status === ActivityStatus::Archived) {
                throw ValidationException::withMessages([
                    'status' => [
                        'Una actividad nueva no puede crearse archivada.',
                    ],
                ]);
            }

            $data['name_es'] = $nameEs;

            $activity = Activity::create([
                ...$data,
                'entity_id' => $entityId,
                'name_en' => $nameEs,
                'slug' => $this->generateUniqueSlug($nameEs, $entityId),
                'booking_type' => $bookingType,
                'status' => $status,
                'visibility' => 'public',
                'published_at' => $status === ActivityStatus::Published
                    ? now()
                    : null,
            ]);

            $activity->categories()->sync($categoryIds);

            app(SafeNotificationSender::class)->sendToMany(
                User::query()
                    ->where('is_platform_admin', true)
                    ->get(),
                new PlatformActivityCreated(
                    activityId: $activity->id,
                    entityId: $activity->entity_id,
                    activityName: $activity->name_es,
                ),
                'activity.created.platform_admin',
                [
                    'activity_id' => $activity->id,
                    'entity_id' => $activity->entity_id,
                ],
            );

            return $activity->load('categories', 'sessions');
        });
    }

    public function update(Activity $activity, array $data): Activity
    {
        $this->ensureBelongsToCurrentTenant($activity);

        if ($activity->trashed()) {
            abort(404);
        }

        $previousImage = null;

        $updatedActivity = DB::transaction(
            function () use (
                $activity,
                $data,
                &$previousImage,
            ): Activity {
                $activity = Activity::query()
                    ->lockForUpdate()
                    ->findOrFail($activity->id);

                $previousImage = $activity->image;

                $previousStatus = $this->resolveActivityStatus(
                    $activity->status,
                );

                $previousBookingType = $this->resolveBookingType(
                    $activity->booking_type,
                );

                $hasCategoryIds = array_key_exists(
                    'category_ids',
                    $data,
                );

                $categoryIds = $data['category_ids'] ?? null;

                $this->removeManagedFields($data);

                if (
                    array_key_exists('image', $data)
                    && blank($data['image'])
                ) {
                    $data['image'] = self::DEFAULT_IMAGE;
                }

                if ($hasCategoryIds) {
                    if (! is_array($categoryIds)) {
                        throw ValidationException::withMessages([
                            'category_ids' => [
                                'Debes seleccionar al menos una categoría.',
                            ],
                        ]);
                    }

                    $this->validateCategories($categoryIds, false);
                }

                $nameEs = trim(
                    $data['name_es'] ?? $activity->name_es,
                );

                $bookingType = $this->resolveBookingType(
                    $data['booking_type'] ?? $previousBookingType,
                );

                $status = $this->resolveActivityStatus(
                    $data['status'] ?? $previousStatus,
                );

                $hasSessions = ActivitySession::withTrashed()
                    ->where('activity_id', $activity->id)
                    ->exists();

                if (
                    $bookingType !== $previousBookingType
                    && $hasSessions
                ) {
                    throw ValidationException::withMessages([
                        'booking_type' => [
                            'No se puede cambiar el tipo de reserva cuando la actividad ya tiene sesiones asociadas.',
                        ],
                    ]);
                }

                if (
                    $status === ActivityStatus::Archived
                    && ! $this->hasReservationsOrTickets($activity)
                ) {
                    throw ValidationException::withMessages([
                        'status' => [
                            'Solo se pueden archivar actividades que tengan reservas o entradas.',
                        ],
                    ]);
                }

                $publishedAt = match (true) {
                    $status !== ActivityStatus::Published => null,
                    $previousStatus !== ActivityStatus::Published => now(),
                    default => $activity->published_at ?? now(),
                };

                $slug = $activity->slug;

                if ($nameEs !== $activity->name_es) {
                    $slug = $this->generateUniqueSlug(
                        $nameEs,
                        $activity->entity_id,
                        $activity->id,
                    );
                }

                $activity->update([
                    ...$data,
                    'name_es' => $nameEs,
                    'name_en' => $nameEs,
                    'slug' => $slug,
                    'booking_type' => $bookingType,
                    'status' => $status,
                    'visibility' => 'public',
                    'published_at' => $publishedAt,
                ]);

                if ($hasCategoryIds) {
                    $activity->categories()->sync($categoryIds);
                }

                if ($status !== $previousStatus) {
                    $this->syncSessionStatuses(
                        $activity,
                        $status,
                    );
                }

                return $activity->refresh()->load(
                    'categories',
                    'sessions',
                );
            },
        );

        if ($previousImage !== $updatedActivity->image) {
            $this->deleteActivityImage(
                $previousImage,
                $updatedActivity->id,
            );
        }

        return $updatedActivity;
    }

    public function delete(Activity $activity): void
    {
        $this->ensureBelongsToCurrentTenant($activity);

        if ($activity->trashed()) {
            abort(404);
        }

        if ($this->hasReservationsOrTickets($activity)) {
            throw ValidationException::withMessages([
                'activity' => [
                    'No se puede eliminar una actividad que tiene reservas o entradas. Archívala en su lugar.',
                ],
            ]);
        }

        $imagePath = $activity->image;

        DB::transaction(function () use ($activity): void {
            $activity->sessions()->delete();

            $activity->delete();
        });

        $this->deleteActivityImage(
            $imagePath,
            $activity->id,
        );
    }

    public function archive(Activity $activity): Activity
    {
        return $this->update($activity, [
            'status' => ActivityStatus::Archived,
        ]);
    }

    private function deleteActivityImage(
        ?string $path,
        int|string|null $ignoreActivityId = null,
    ): void {
        if (
            blank($path)
            || $path === self::DEFAULT_IMAGE
            || dirname($path) !== self::IMAGE_DIRECTORY
        ) {
            return;
        }

        $isUsedByAnotherActivity = Activity::withTrashed()
            ->where('image', $path)
            ->when(
                $ignoreActivityId !== null,
                fn ($query) => $query->where(
                    'id',
                    '!=',
                    $ignoreActivityId,
                ),
            )
            ->exists();

        if ($isUsedByAnotherActivity) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    private function removeManagedFields(array &$data): void
    {
        unset(
            $data['entity_id'],
            $data['slug'],
            $data['name_en'],
            $data['short_description_en'],
            $data['description_en'],
            $data['visibility'],
            $data['published_at'],
            $data['category_ids'],
            $data['starts_at'],
            $data['ends_at'],
        );
    }

    private function validateCategories(
        array $categoryIds,
        bool $requireAtLeastOne = true,
    ): void {
        $categoryIds = array_map('intval', $categoryIds);

        if ($requireAtLeastOne && $categoryIds === []) {
            throw ValidationException::withMessages([
                'category_ids' => [
                    'Debes seleccionar al menos una categoría.',
                ],
            ]);
        }

        if ($categoryIds === []) {
            return;
        }

        if (
            count($categoryIds)
            !== count(array_unique($categoryIds))
        ) {
            throw ValidationException::withMessages([
                'category_ids' => [
                    'No se pueden asignar categorías duplicadas.',
                ],
            ]);
        }

        $validCategoriesCount = ActivityCategory::query()
            ->whereIn('id', $categoryIds)
            ->where(
                'entity_id',
                $this->tenantContext->id(),
            )
            ->where(
                'status',
                ActiveStatus::Active->value,
            )
            ->count();

        if ($validCategoriesCount !== count($categoryIds)) {
            throw ValidationException::withMessages([
                'category_ids' => [
                    'Una o varias categorías no son válidas, no están activas o no pertenecen a esta entidad.',
                ],
            ]);
        }
    }

    private function syncSessionStatuses(
        Activity $activity,
        ActivityStatus $newStatus,
    ): void {
        if ($newStatus === ActivityStatus::Published) {
            $activity->sessions()
                ->where('status', ActivitySessionStatus::Inactive->value)
                ->update([
                    'status' => ActivitySessionStatus::Scheduled->value,
                ]);

            return;
        }

        $sessionStatus = match (true) {
            $newStatus === ActivityStatus::Archived
                => ActivitySessionStatus::Archived,

            $newStatus === ActivityStatus::Cancelled
                => ActivitySessionStatus::Cancelled,

            $newStatus === ActivityStatus::Draft
                => ActivitySessionStatus::Inactive,

            default => null,
        };

        if ($sessionStatus === null) {
            return;
        }

        $activity->sessions()
            ->update(['status' => $sessionStatus->value]);
    }

    private function generateUniqueSlug(
        string $name,
        int|string $entityId,
        int|string|null $ignoreActivityId = null,
    ): string {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'actividad';
        }

        $slug = $baseSlug;
        $suffix = 2;

        while (
            Activity::withTrashed()
                ->where('entity_id', $entityId)
                ->where('slug', $slug)
                ->when(
                    $ignoreActivityId !== null,
                    fn ($query) => $query->where(
                        'id',
                        '!=',
                        $ignoreActivityId,
                    ),
                )
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    private function resolveBookingType(mixed $value): BookingType
    {
        return $value instanceof BookingType
            ? $value
            : BookingType::from($value);
    }

    private function resolveActivityStatus(mixed $value): ActivityStatus
    {
        return $value instanceof ActivityStatus
            ? $value
            : ActivityStatus::from($value);
    }

    private function hasReservationsOrTickets(Activity $activity): bool
    {
        return $activity->reservations()->exists()
            || $activity->tickets()->exists();
    }

    private function ensureBelongsToCurrentTenant(Activity $activity): void
    {
        if (
            ! $this->tenantContext->has()
            || (int) $activity->entity_id !== (int) $this->tenantContext->id()
        ) {
            abort(404);
        }
    }

    private function ensureActivityLimit(): void
    {
        $entity = $this->tenantContext->entity();

        Entity::query()
            ->whereKey($entity->id)
            ->lockForUpdate()
            ->firstOrFail();

        $limit = $this->entityPlanService->limit(
            $entity,
            'activities',
        );

        if ($limit === null || $limit->value === null) {
            return;
        }

        $currentCount = Activity::query()
            ->where('entity_id', $entity->id)
            ->count();

        if ($currentCount >= (int) $limit->value) {
            throw ValidationException::withMessages([
                'activities' => [
                    'Has alcanzado el límite de actividades de tu plan. '
                    . 'Actualiza tu plan para crear más actividades.',
                ],
            ]);
        }
    }
}
