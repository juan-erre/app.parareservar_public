<?php

namespace App\Http\Resources\Api\V1\Tenant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity_id' => $this->entity_id,

            'name_es' => $this->name_es,
            'name_en' => $this->name_en,
            'code' => $this->code,

            'type' => $this->type->value,
            'calculation_type' => $this->calculation_type->value,

            'value' => (float) $this->value,
            'tax_rate' => (float) $this->tax_rate,

            'application' => $this->application->value,
            'is_optional' => $this->is_optional,

            'status' => $this->status->value,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}