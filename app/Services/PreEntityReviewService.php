<?php

namespace App\Services;

use App\Enums\PreEntityStatus;
use App\Models\Entity;
use App\Models\PreEntity;
use App\Models\User;
use App\Notifications\PreEntityReviewResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class PreEntityReviewService
{
    public function approve(
        PreEntity $preEntity,
        User $admin,
        int $subscriptionPlanId,
    ): Entity {
        $this->authorizeReviewer($admin);

        return DB::transaction(function () use (
            $preEntity,
            $admin,
            $subscriptionPlanId,
        ): Entity {
            $request = PreEntity::query()
                ->whereKey($preEntity->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureReviewable($request);

            $owner = User::query()
                ->whereKey($request->user_id)
                ->where('is_platform_admin', false)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if ($owner === null) {
                throw ValidationException::withMessages([
                    'user_id' => 'El usuario solicitante ya no está disponible.',
                ]);
            }

            $entity = app(PlatformEntityService::class)
                ->createFromPreEntity(
                    $request,
                    $subscriptionPlanId,
                );

            $request->forceFill([
                'status' => PreEntityStatus::Approved,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
                'entity_id' => $entity->getKey(),
            ]);

            $request->save();

            $this->notifyApplicantAfterCommit(
                $request,
                PreEntityStatus::Approved,
            );

            return $entity;
        });
    }

    public function reject(
        PreEntity $preEntity,
        User $admin,
        ?string $reason = null,
    ): PreEntity {
        $this->authorizeReviewer($admin);

        return DB::transaction(function () use (
            $preEntity,
            $admin,
            $reason,
        ): PreEntity {
            $request = PreEntity::query()
                ->whereKey($preEntity->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureReviewable($request);

            $normalizedReason = filled($reason)
                ? trim($reason)
                : null;

            $request->forceFill([
                'status' => PreEntityStatus::Rejected,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => $normalizedReason,
            ]);

            $request->save();

            $this->notifyApplicantAfterCommit(
                $request,
                PreEntityStatus::Rejected,
                $normalizedReason,
            );

            return $request->refresh();
        });
    }

    public function changeStatus(
        PreEntity $preEntity,
        User $admin,
        PreEntityStatus $status,
    ): PreEntity {
        $this->authorizeReviewer($admin);

        if (! in_array($status, [
            PreEntityStatus::Pending,
            PreEntityStatus::NeedsInformation,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'El estado seleccionado no se puede establecer manualmente.',
            ]);
        }

        return DB::transaction(function () use (
            $preEntity,
            $admin,
            $status,
        ): PreEntity {
            $request = PreEntity::query()
                ->whereKey($preEntity->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureReviewable($request);

            $request->forceFill([
                'status' => $status,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ]);

            $request->save();

            if ($status === PreEntityStatus::NeedsInformation) {
                $this->notifyApplicantAfterCommit(
                    $request,
                    PreEntityStatus::NeedsInformation,
                );
            }

            return $request->refresh();
        });
    }

    private function notifyApplicantAfterCommit(
        PreEntity $preEntity,
        PreEntityStatus $status,
        ?string $rejectionReason = null,
    ): void {
        $preEntityId = (int) $preEntity->getKey();
        $preEntityName = $preEntity->name;

        DB::afterCommit(function () use (
            $preEntityId,
            $preEntityName,
            $status,
            $rejectionReason,
        ): void {
            try {
                $request = PreEntity::query()
                    ->with('user')
                    ->find($preEntityId);

                $applicant = $request?->user;

                if ($applicant === null || blank($applicant->email)) {
                    Log::warning(
                        'No se pudo enviar el correo sobre la revisión de una solicitud de entidad: el solicitante no está disponible.',
                        [
                            'pre_entity_id' => $preEntityId,
                            'status' => $status->value,
                        ],
                    );

                    return;
                }

                app(SafeNotificationSender::class)->sendTo(
                    $applicant,
                    new PreEntityReviewResult(
                        status: $status,
                        preEntityName: $preEntityName,
                        rejectionReason: $rejectionReason,
                    ),
                    'pre_entity_review.applicant',
                    [
                        'pre_entity_id' => $preEntityId,
                        'status' => $status->value,
                    ],
                );
            } catch (Throwable $exception) {
                Log::error(
                    'No se pudo enviar el correo sobre la revisión de una solicitud de entidad.',
                    [
                        'pre_entity_id' => $preEntityId,
                        'status' => $status->value,
                        'exception' => $exception->getMessage(),
                    ],
                );
            }
        });
    }

    private function authorizeReviewer(User $admin): void
    {
        Gate::authorize('viewAny', Entity::class);

        abort_unless(
            $admin->is_platform_admin
            && (string) auth()->id() === (string) $admin->getKey(),
            403,
        );
    }

    private function ensureReviewable(PreEntity $preEntity): void
    {
        if (! in_array($preEntity->status, [
            PreEntityStatus::Pending,
            PreEntityStatus::NeedsInformation,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Esta solicitud ya ha sido aprobada o rechazada y no se puede modificar.',
            ]);
        }
    }
}
