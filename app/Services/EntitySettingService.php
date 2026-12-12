<?php

namespace App\Services;

use App\Enums\SettingType;
use App\Models\Entity;
use App\Models\EntitySetting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JsonException;

class EntitySettingService
{
    public function paginate(
        Entity $entity,
        ?string $section = null,
    ): LengthAwarePaginator {
        return EntitySetting::query()
            ->where('entity_id', $entity->id)
            ->when(
                $section !== null,
                fn ($query) => $query->where('section', $section)
            )
            ->orderBy('section')
            ->orderBy('key')
            ->paginate();
    }

    public function create(
        Entity $entity,
        array $data,
    ): EntitySetting {
        return DB::transaction(function () use ($entity, $data) {
            $exists = EntitySetting::query()
                ->where('entity_id', $entity->id)
                ->where('key', $data['key'])
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'key' => 'The key already exists for this entity.',
                ]);
            }

            $type = SettingType::from($data['type']);

            return EntitySetting::query()->create([
                'entity_id' => $entity->id,
                'section' => $data['section'] ?? 'general',
                'key' => $data['key'],
                'value' => $this->encodeValue($data['value'] ?? null, $type),
                'type' => $type,
            ]);
        });
    }

    public function update(
        EntitySetting $setting,
        array $data,
    ): EntitySetting {
        return DB::transaction(function () use ($setting, $data) {
            $setting = EntitySetting::query()
                ->lockForUpdate()
                ->findOrFail($setting->id);

            $section = $data['section'] ?? $setting->section;
            $key = $data['key'] ?? $setting->key;
            $type = isset($data['type'])
                ? SettingType::from($data['type'])
                : $setting->type;

            if ($key !== $setting->key) {
                $exists = EntitySetting::query()
                    ->where('entity_id', $setting->entity_id)
                    ->where('key', $key)
                    ->where('id', '!=', $setting->id)
                    ->exists();

                if ($exists) {
                    throw ValidationException::withMessages([
                        'key' => 'The key already exists for this entity.',
                    ]);
                }
            }

            $value = array_key_exists('value', $data)
                ? $this->encodeValue($data['value'], $type)
                : $setting->value;

            $setting->update([
                'section' => $section,
                'key' => $key,
                'value' => $value,
                'type' => $type,
            ]);

            return $setting->refresh();
        });
    }

    private function encodeValue(
        mixed $value,
        SettingType $type,
    ): ?string {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            SettingType::String => $this->encodeString($value),
            SettingType::Boolean => $this->encodeBoolean($value),
            SettingType::Integer => $this->encodeInteger($value),
            SettingType::Decimal => $this->encodeDecimal($value),
            SettingType::Json => $this->encodeJson($value),
        };
    }

    private function encodeString(mixed $value): string
    {
        if (! is_string($value)) {
            throw ValidationException::withMessages([
                'value' => 'The value must be a string.',
            ]);
        }

        return $value;
    }

    private function encodeBoolean(mixed $value): string
    {
        if (! is_bool($value)) {
            throw ValidationException::withMessages([
                'value' => 'The value must be a boolean.',
            ]);
        }

        return $value ? '1' : '0';
    }

    private function encodeInteger(mixed $value): string
    {
        if (! is_int($value)) {
            throw ValidationException::withMessages([
                'value' => 'The value must be an integer.',
            ]);
        }

        return (string) $value;
    }

    private function encodeDecimal(mixed $value): string
    {
        if (
            ! is_int($value)
            && ! is_float($value)
            && ! (
                is_string($value)
                && is_numeric($value)
            )
        ) {
            throw ValidationException::withMessages([
                'value' => 'The value must be a decimal number.',
            ]);
        }

        return (string) $value;
    }

    private function encodeJson(mixed $value): string
    {
        try {
            return json_encode(
                $value,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'value' => 'The value must be valid JSON.',
            ]);
        }
    }
}