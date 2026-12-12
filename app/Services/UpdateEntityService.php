<?php

namespace App\Services;

use App\Models\Entity;
use App\Support\EntityData;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateEntityService
{
    private const EDITABLE_FIELDS = [
        'name',
        'legal_name',
        'tax_id',
        'email',
        'phone',
        'website',
        'logo',
        'contact_person',
        'notes',
        'timezone',
        'locale',
    ];

    private const LOGO_DIRECTORY = 'imagenes/entidades/logos';

    private const DEFAULT_LOGO = 'imagenes/entidades/logos/logo_default.webp';

    public function update(Entity $entity, array $data): Entity
    {
        $data = EntityData::normalize(
            Arr::only($data, self::EDITABLE_FIELDS),
        );

        [$updatedEntity, $previousLogo] = DB::transaction(
            function () use ($entity, $data): array {
                $entity = Entity::query()
                    ->lockForUpdate()
                    ->findOrFail($entity->getKey());

                $previousLogo = $entity->logo;

                $entity->fill($data);

                $entity->save();

                return [
                    $entity->refresh(),
                    $previousLogo,
                ];
            },
        );

        $newLogo = $updatedEntity->logo;

        if (
            filled($previousLogo)
            && $previousLogo !== $newLogo
            && $this->isManagedLogo($previousLogo)
        ) {
            Storage::disk('public')->delete($previousLogo);
        }

        return $updatedEntity;
    }

    private function isManagedLogo(string $path): bool
    {
        return str_starts_with(
            $path,
            self::LOGO_DIRECTORY . '/',
        ) && $path !== self::DEFAULT_LOGO;
    }
}
