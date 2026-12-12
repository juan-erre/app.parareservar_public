<?php

namespace App\Filament\Entity\Resources\ActivityCategories\Pages;

use App\Filament\Entity\Resources\ActivityCategories\ActivityCategoryResource;
use App\Models\ActivityCategory;
use App\Services\ActivityCategoryService;
use App\Tenancy\TenantContext;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateActivityCategory extends CreateRecord
{
    protected static string $resource = ActivityCategoryResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(ActivityCategoryService::class)->create(
            app(TenantContext::class)->entity(),
            $data,
        );
    }
}