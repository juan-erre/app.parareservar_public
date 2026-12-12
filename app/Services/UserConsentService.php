<?php

namespace App\Services;

use App\Enums\ConsentStatus;
use App\Enums\ConsentType;
use App\Models\LegalDocument;
use App\Models\User;
use App\Models\UserConsent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Activity;
use Illuminate\Validation\ValidationException;

// Es un servicio robusto y altamente cumplidor con normativas de privacidad (como GDPR), diseñado para gestionar de forma transparente la trazabilidad legal de las aceptaciones de términos, asegurando que cada versión de un documento aceptada por un usuario quede registrada con su respectiva evidencia técnica (IP, navegador, versión y fecha).
class UserConsentService
{
    /**
     * Crea un consentimiento asociado a un documento legal existente.
     *
     * Este método conserva el alcance indicado en $data.
     */

    public function create(
        User $user,
        array $data,
        Request $request,
    ): UserConsent {
        return DB::transaction(function () use (
            $user,
            $data,
            $request,
        ): UserConsent {
            $legalDocument = LegalDocument::query()
                ->whereKey($data['legal_document_id'])
                ->lockForUpdate()
                ->first();

            if ($legalDocument === null) {
                throw ValidationException::withMessages([
                    'legal_document_id' => 'El documento legal indicado no existe.',
                ]);
            }

            $consentType = $data['consent_type'] instanceof ConsentType
                ? $data['consent_type']
                : ConsentType::tryFrom((string) $data['consent_type']);

            if ($consentType === null) {
                throw ValidationException::withMessages([
                    'consent_type' => 'El tipo de consentimiento indicado no es válido.',
                ]);
            }

            $entityId = $data['entity_id'] ?? null;
            $activityId = $data['activity_id'] ?? null;

            // Un consentimiento global no puede incluir actividad ni entidad.
            if ($entityId === null && $activityId !== null) {
                throw ValidationException::withMessages([
                    'activity_id' => 'Una actividad requiere una entidad.',
                ]);
            }

            // El documento debe pertenecer exactamente al ámbito indicado.
            if (
                ($legalDocument->entity_id === null && $entityId !== null)
                || (
                    $legalDocument->entity_id !== null
                    && (
                        $entityId === null
                        || (int) $legalDocument->entity_id !== (int) $entityId
                    )
                )
            ) {
                throw ValidationException::withMessages([
                    'legal_document_id' => 'El documento legal no corresponde al ámbito indicado.',
                ]);
            }

            // La actividad debe pertenecer a la entidad indicada.
            if ($activityId !== null) {
                $activity = Activity::query()
                    ->whereKey($activityId)
                    ->lockForUpdate()
                    ->first();

                if (
                    $activity === null
                    || (int) $activity->entity_id !== (int) $entityId
                ) {
                    throw ValidationException::withMessages([
                        'activity_id' => 'La actividad no pertenece a la entidad indicada.',
                    ]);
                }
            }

            if (
                $legalDocument->type !== $consentType->legalDocumentType()->value
            ) {
                throw ValidationException::withMessages([
                    'legal_document_id' => 'El documento legal no corresponde al tipo de consentimiento.',
                ]);
            }

            if (
                $legalDocument->status !== \App\Enums\LegalDocumentStatus::Published
                || $legalDocument->published_at === null
                || $legalDocument->published_at->isFuture()
            ) {
                throw ValidationException::withMessages([
                    'legal_document_id' => 'El documento legal no está publicado y vigente.',
                ]);
            }

            $consent = UserConsent::query()->create([
                'user_id' => $user->id,
                'entity_id' => $entityId,
                'activity_id' => $activityId,
                'legal_document_id' => $legalDocument->id,
                'consent_type' => $consentType->value,
                'status' => ConsentStatus::Granted,
                'document_version' => $legalDocument->version,
                'document_url' => $legalDocument->url,
                'granted_at' => now(),
                'revoked_at' => null,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => $data['metadata'] ?? null,
            ]);

            return $consent->refresh();
        });
    }


    /**
     * Revoca un consentimiento existente.
     *
     * El registro se conserva para mantener el historial.
     */
    public function revoke(
        UserConsent $consent,
    ): UserConsent {
        return DB::transaction(function () use ($consent): UserConsent {
            $consent = UserConsent::query()
                ->whereKey($consent->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($consent->status !== ConsentStatus::Revoked) {
                $consent->update([
                    'status' => ConsentStatus::Revoked,
                    'revoked_at' => now(),
                ]);
            }

            return $consent->refresh();
        });
    }


    /**
     * Obtiene el último consentimiento global de un usuario
     * para un tipo determinado.
     */
    public function latestForUser(
        User $user,
        ConsentType|string $consentType,
    ): ?UserConsent {
        $type = $consentType instanceof ConsentType
            ? $consentType->value
            : $consentType;

        return UserConsent::query()
            ->where('user_id', $user->id)
            ->where('consent_type', $type)
            ->whereNull('entity_id')
            ->whereNull('activity_id')
            ->latest('id')
            ->first();
    }

    /**
     * Indica si el último consentimiento global está concedido.
     */
    public function isGranted(
        User $user,
        ConsentType|string $consentType,
    ): bool {
        $consent = $this->latestForUser($user, $consentType);

        if ($consent === null) {
            return false;
        }

        $status = $consent->status instanceof ConsentStatus
            ? $consent->status
            : ConsentStatus::tryFrom((string) $consent->status);

        return $status === ConsentStatus::Granted;
    }

    /**
     * Registra una aceptación de un documento legal global.
     *
     * Si ya existe una aceptación vigente para el mismo documento,
     * devuelve el registro existente.
     *
     * Si el último registro está revocado, crea uno nuevo y conserva
     * el registro revocado como histórico.
     */
    public function grantGlobalConsent(
        User $user,
        ConsentType $consentType,
        Request $request,
    ): UserConsent {
        return DB::transaction(function () use (
            $user,
            $consentType,
            $request,
        ): UserConsent {
            $document = $consentType->publishedLegalDocument();

            if ($document === null) {
                throw new RuntimeException(
                    'No existe un documento legal global publicado para el '
                    . 'consentimiento [' . $consentType->value . '].',
                );
            }

            $existingConsent = UserConsent::query()
                ->where('user_id', $user->id)
                ->where('legal_document_id', $document->id)
                ->where('consent_type', $consentType->value)
                ->whereNull('entity_id')
                ->whereNull('activity_id')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($existingConsent !== null) {
                $status = $existingConsent->status instanceof ConsentStatus
                    ? $existingConsent->status
                    : ConsentStatus::tryFrom(
                        (string) $existingConsent->status,
                    );

                if ($status === ConsentStatus::Granted) {
                    return $existingConsent;
                }

                // Si estaba revocado, no se modifica.
                // Se crea un nuevo registro para conservar el historial.
            }

            return $this->create(
                $user,
                [
                    'entity_id' => null,
                    'activity_id' => null,
                    'legal_document_id' => $document->id,
                    'consent_type' => $consentType,
                    'metadata' => [
                        'source' => 'platform_admin',
                    ],
                ],
                $request,
            );
        });
    }
}
