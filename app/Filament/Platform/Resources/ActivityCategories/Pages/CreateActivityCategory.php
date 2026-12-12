<?php

namespace App\Filament\Platform\Resources\ActivityCategories\Pages;

use App\Filament\Platform\Resources\ActivityCategories\ActivityCategoryResource;
use App\Models\ActivityCategory;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CreateActivityCategory extends CreateRecord
{
    protected static string $resource = ActivityCategoryResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $data['entity_id'] = null;
        $data['parent_id'] = null;
        $data['slug'] = $this->generateUniqueSlug($data['name_es']);

        return ActivityCategory::query()->create($data);
    }

    private function generateUniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $suffix = 2;

        while (
            ActivityCategory::withTrashed()
                ->whereNull('entity_id')
                ->whereNull('parent_id')
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
