<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Models\Entity;
use App\Models\Venue;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VenueService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function paginate(Entity $entity): LengthAwarePaginator
    {
        $this->ensureEntityIsCurrentTenant($entity);

        return $entity
            ->venues()
            ->orderBy('name_es')
            ->paginate();
    }

    public function create(Entity $entity, array $data): Venue
    {
        $this->ensureEntityIsCurrentTenant($entity);

        return DB::transaction(function () use ($entity, $data): Venue {
            // Serializa las creaciones de sedes de esta entidad.
            Entity::query()
                ->whereKey($entity->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $nameEs = trim($data['name_es']);
            $slug = $this->generateUniqueSlug($entity, $nameEs);

            return $entity->venues()->create([
                'name_es' => $nameEs,
                'name_en' => filled($data['name_en'] ?? null)
                    ? trim($data['name_en'])
                    : $nameEs,
                'slug' => $slug,
                'description_es' => $data['description_es'] ?? null,
                'description_en' => $data['description_en'] ?? null,
                'address' => $data['address'] ?? null,
                'address_2' => $data['address_2'] ?? null,
                'city' => $data['city'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'province' => $data['province'] ?? null,
                'country' => $data['country'] ?? 'ES',
                'latitude' => null,
                'longitude' => null,
                'capacity' => $data['capacity'] ?? null,
                'status' => $data['status'] ?? ActiveStatus::Active,
            ]);
        });
    }

    public function update(Venue $venue, array $data): Venue
    {
        $this->ensureBelongsToCurrentTenant($venue);

        if ($venue->trashed()) {
            abort(404);
        }

        return DB::transaction(function () use ($venue, $data): Venue {
            $lockedVenue = Venue::query()
                ->where('entity_id', $this->tenantContext->id())
                ->lockForUpdate()
                ->findOrFail($venue->id);

            if ($lockedVenue->trashed()) {
                abort(404);
            }

            // Solo se actualizan campos expresamente permitidos.
            $data = Arr::only($data, [
                'name_es',
                'name_en',
                'description_es',
                'description_en',
                'address',
                'address_2',
                'city',
                'postal_code',
                'province',
                'country',
                'capacity',
                'status',
            ]);

            if (isset($data['name_es'])) {
                $data['name_es'] = trim($data['name_es']);
            }

            if (isset($data['name_en'])) {
                $data['name_en'] = trim($data['name_en']);
            }

            $hasAssociations =
                $lockedVenue->sessions()->withTrashed()->exists()
                || $lockedVenue->sections()->withTrashed()->exists();

            if ($hasAssociations) {
                // Una sede con sesiones o secciones debe permanecer activa.
                $data['status'] = ActiveStatus::Active;
            }

            $lockedVenue->update($data);

            return $lockedVenue->refresh();
        });
    }

    public function delete(Venue $venue): void
    {
        $this->ensureBelongsToCurrentTenant($venue);

        if ($venue->trashed()) {
            abort(404);
        }

        DB::transaction(function () use ($venue): void {
            $lockedVenue = Venue::query()
                ->where('entity_id', $this->tenantContext->id())
                ->lockForUpdate()
                ->findOrFail($venue->id);

            if ($lockedVenue->trashed()) {
                abort(404);
            }

            if ($lockedVenue->status === ActiveStatus::Active) {
                throw ValidationException::withMessages([
                    'status' => 'No se puede eliminar una sede que esté activa. Cámbiala a inactiva antes de eliminarla.',
                ]);
            }

            if ($lockedVenue->sessions()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'venue' => [
                        'No se puede eliminar una sede que tiene sesiones asociadas. '
                        . 'Reasigna las sesiones o conserva la sede.',
                    ],
                ]);
            }

            if ($lockedVenue->sections()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'venue' => [
                        'No se puede eliminar una sede que tiene secciones asociadas. '
                        . 'Gestiona primero sus secciones y asientos.',
                    ],
                ]);
            }

            $lockedVenue->delete();
        });
    }

    private function generateUniqueSlug(Entity $entity, string $name): string
    {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'sede';
        }

        $slug = $baseSlug;
        $suffix = 2;

        while (
            Venue::withTrashed()
                ->where('entity_id', $entity->getKey())
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    private function ensureEntityIsCurrentTenant(Entity $entity): void
    {
        if ($entity->getKey() !== $this->tenantContext->id()) {
            abort(404);
        }
    }

    private function ensureBelongsToCurrentTenant(Venue $venue): void
    {
        if ($venue->entity_id !== $this->tenantContext->id()) {
            abort(404);
        }
    }
}
