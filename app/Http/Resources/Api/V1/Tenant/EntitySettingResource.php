<?php

namespace App\Http\Resources\Api\V1\Tenant;

use App\Enums\SettingType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use JsonException;

class EntitySettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity_id' => $this->entity_id,
            'section' => $this->section,
            'key' => $this->key,
            'type' => $this->type->value,
            'value' => $this->decodeValue(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function decodeValue(): mixed
    {
        if ($this->value === null) {
            return null;
        }

        return match ($this->type) {
            SettingType::String => $this->value,
            SettingType::Boolean => $this->value === '1',
            SettingType::Integer => (int) $this->value,
            SettingType::Decimal => (float) $this->value,
            SettingType::Json => $this->decodeJson(),
        };
    }

    private function decodeJson(): mixed
    {
        try {
            return json_decode(
                $this->value,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            return null;
        }
    }
}