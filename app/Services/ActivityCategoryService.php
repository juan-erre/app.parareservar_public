<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Models\ActivityCategory;
use App\Models\Entity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ActivityCategoryService
{
    public function paginate(Entity $entity): LengthAwarePaginator
    {
        return ActivityCategory::query()
            ->where('entity_id', $entity->id)
            ->orderBy('sort_order')
            ->orderBy('name_es')
            ->paginate();
    }

    public function show(
        Entity $entity,
        ActivityCategory $category,
    ): ActivityCategory {
        if ($category->entity_id !== $entity->id) {
            abort(404);
        }

        return $category;
    }

    public function create(
        Entity $entity,
        array $data,
    ): ActivityCategory {
        return DB::transaction(function () use ($entity, $data) {
            $parentId = $data['parent_id'] ?? null;

            $this->validateParent($parentId);

            $nameEs = trim($data['name_es']);
            $slug = $this->generateUniqueSlug($entity, $nameEs);

            return $entity->activityCategories()->create([
                'parent_id' => $parentId,
                'name_es' => $nameEs,
                'name_en' => $nameEs,
                'slug' => $slug,
                'description_es' => $data['description_es'] ?? null,
                'description_en' => null,
                'status' => $data['status'] ?? ActiveStatus::Active->value,
                'sort_order' => 0,
            ]);
        });
    }

    public function update(
        Entity $entity,
        ActivityCategory $category,
        array $data,
    ): ActivityCategory {
        return DB::transaction(function () use (
            $entity,
            $category,
            $data,
        ) {
            $category = ActivityCategory::query()
                ->lockForUpdate()
                ->findOrFail($category->id);

            if ($category->entity_id !== $entity->id) {
                abort(404);
            }

            // La categoría padre no se puede modificar.
            unset(
                $data['entity_id'],
                $data['parent_id'],
                $data['slug'],
                $data['name_en'],
                $data['description_en'],
                $data['sort_order'],
            );

            if ($category->activities()->exists()) {
                if (
                    array_key_exists('status', $data)
                    && $data['status'] !== ActiveStatus::Active->value
                    && $data['status'] !== ActiveStatus::Active
                ) {
                    throw ValidationException::withMessages([
                        'status' => [
                            'Una categoría con actividades asociadas debe permanecer activa.',
                        ],
                    ]);
                }

                $data['status'] = ActiveStatus::Active;
            }

            $category->update($data);

            return $category->refresh();
        });
    }

    public function delete(
        Entity $entity,
        ActivityCategory $category,
    ): void {
        DB::transaction(function () use ($entity, $category) {
            $category = ActivityCategory::query()
                ->lockForUpdate()
                ->findOrFail($category->id);

            if (
                $category->entity_id !== $entity->id
                || $category->parent_id === null
            ) {
                throw ValidationException::withMessages([
                    'category' => [
                        'Solo se pueden eliminar categorías hijas de la entidad actual.',
                    ],
                ]);
            }

            if ($category->activities()->exists()) {
                throw ValidationException::withMessages([
                    'category' => [
                        'No se puede eliminar una categoría que tiene actividades asociadas.',
                    ],
                ]);
            }

            if ($category->children()->exists()) {
                throw ValidationException::withMessages([
                    'category' => [
                        'No se puede eliminar una categoría que tiene categorías hijas.',
                    ],
                ]);
            }

            $category->delete();
        });
    }

    private function generateUniqueSlug(
        Entity $entity,
        string $name,
    ): string {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'categoria';
        }

        $slug = $baseSlug;
        $suffix = 2;

        while (
            ActivityCategory::withTrashed()
                ->where('entity_id', $entity->id)
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    private function validateParent(?int $parentId): void
    {
        if ($parentId === null) {
            throw ValidationException::withMessages([
                'parent_id' => [
                    'Debes seleccionar una categoría global.',
                ],
            ]);
        }

        $parent = ActivityCategory::query()
            ->whereKey($parentId)
            ->whereNull('entity_id')
            ->whereNull('parent_id')
            ->where('status', ActiveStatus::Active->value)
            ->lockForUpdate()
            ->first();

        if ($parent === null) {
            throw ValidationException::withMessages([
                'parent_id' => [
                    'La categoría global seleccionada no existe o está inactiva.',
                ],
            ]);
        }
    }
}
