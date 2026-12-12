<?php

namespace App\Filament\Entity\Resources;

use App\Tenancy\TenantContext;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;

abstract class TenantResource extends Resource
{
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(
            $query->getModel()->getTable() . '.entity_id',
            $tenantContext->id(),
        );
    }
}

// Aislamiento multi-tenant del panel Entity: Clase que nos permite limitar los resources que puede devolver un tenant (solo los suyos)