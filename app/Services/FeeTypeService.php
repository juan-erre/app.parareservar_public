<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Models\FeeType;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

class FeeTypeService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function create(array $data): FeeType
    {
        return DB::transaction(function () use ($data): FeeType {
            $feeType = FeeType::query()->create([
                ...$data,
                'entity_id' => $this->tenantContext->id(),
                'status' => $data['status'] ?? ActiveStatus::Active,
                'is_optional' => $data['is_optional'] ?? false,
            ]);

            return $feeType->refresh();
        });
    }

    public function update(
        FeeType $feeType,
        array $data,
    ): FeeType {
        $this->ensureBelongsToCurrentTenant($feeType);

        return DB::transaction(function () use (
            $feeType,
            $data,
        ): FeeType {
            $feeType->update($data);

            return $feeType->refresh();
        });
    }

    public function delete(FeeType $feeType): void
    {
        $this->ensureBelongsToCurrentTenant($feeType);

        $feeType->delete();
    }

    private function ensureBelongsToCurrentTenant(
        FeeType $feeType,
    ): void {
        if ($feeType->entity_id !== $this->tenantContext->id()) {
            abort(404);
        }
    }
}