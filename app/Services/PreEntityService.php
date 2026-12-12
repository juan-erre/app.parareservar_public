<?php

namespace App\Services;

use App\Enums\PreEntityStatus;
use App\Models\PreEntity;
use App\Models\User;
use App\Notifications\PlatformPreEntitySubmitted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PreEntityService
{
    private const LOGO_DIRECTORY = 'imagenes/entidades/logos';

    public function create(User $user, array $data): PreEntity
    {
        $logo = $data['logo'] ?? null;

        $data = Arr::only($data, [
            'name',
            'legal_name',
            'tax_id',
            'email',
            'phone',
            'website',
            'contact_person',
            'notes',
        ]);

        $logoPath = null;

        if ($logo instanceof UploadedFile) {
            $logoPath = $logo->store(
                self::LOGO_DIRECTORY,
                'public',
            );

            if (! $logoPath) {
                throw new RuntimeException(
                    'No se ha podido almacenar el logo de la solicitud.',
                );
            }
        }

        try {
            $preEntity = DB::transaction(function () use (
                $user,
                $data,
                $logoPath,
            ): PreEntity {
                $preEntity = new PreEntity($data);

                $preEntity->user()->associate($user);

                $preEntity->status = PreEntityStatus::Pending;
                $preEntity->timezone = 'Europe/Madrid';
                $preEntity->logo = $logoPath;

                $preEntity->save();

                return $preEntity->refresh();
            });
        } catch (Throwable $exception) {
            if ($logoPath !== null) {
                Storage::disk('public')->delete($logoPath);
            }

            throw $exception;
        }

        DB::afterCommit(function () use ($preEntity): void {
            $this->notifyPlatformAdmins($preEntity);
        });

        return $preEntity;
    }

    private function notifyPlatformAdmins(PreEntity $preEntity): void
    {
        try {
            $preEntity->loadMissing('user');

            $applicant = $preEntity->user;

            $applicantName = trim(
                ($applicant?->first_name ?? '') . ' '
                . ($applicant?->last_name ?? ''),
            );

            if ($applicantName === '') {
                $applicantName = $applicant?->email ?? 'Usuario';
            }

            $applicantEmail = $applicant?->email ?? '';

            $notification = new PlatformPreEntitySubmitted(
                preEntityId: (int) $preEntity->getKey(),
                preEntityName: $preEntity->name,
                applicantName: $applicantName,
                applicantEmail: $applicantEmail,
            );

            $platformAdmins = User::query()
                ->where('is_platform_admin', true)
                ->whereNull('deleted_at')
                ->get();

            app(SafeNotificationSender::class)->sendToMany(
                $platformAdmins,
                $notification,
                'pre_entity.submitted.platform_admins',
                [
                    'pre_entity_id' => $preEntity->getKey(),
                ],
            );
        } catch (Throwable $exception) {
            Log::error(
                'No se pudieron notificar los administradores de plataforma sobre una nueva solicitud.',
                [
                    'pre_entity_id' => $preEntity->getKey(),
                    'exception' => $exception->getMessage(),
                ],
            );
        }
    }
}
