<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\SettingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateEntitySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $entity = $this->route('entity');
        $setting = $this->route('setting');

        return [
            'section' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
            ],

            'key' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('entity_settings', 'key')
                    ->where(
                        fn ($query) => $query->where(
                            'entity_id',
                            $entity->id,
                        ),
                    )
                    ->ignore($setting->id),
            ],

            'value' => [
                'sometimes',
                'nullable',
            ],

            'type' => [
                'sometimes',
                Rule::enum(SettingType::class),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $setting = $this->route('setting');

                $requestedType = $this->filled('type')
                    ? SettingType::tryFrom(
                        (string) $this->input('type'),
                    )
                    : null;

                if (
                    $this->filled('type')
                    && $requestedType !== null
                    && ! $this->has('value')
                    && $requestedType !== $setting->type
                ) {
                    $validator->errors()->add(
                        'value',
                        'The value is required when changing the setting type.',
                    );
                }

                if (
                    ! $this->has('value')
                    || $this->input('value') === null
                ) {
                    return;
                }

                $type = $requestedType
                    ?? $setting->type;

                $value = $this->input('value');

                if (
                    $type === SettingType::Boolean
                    && ! is_bool($value)
                ) {
                    $validator->errors()->add(
                        'value',
                        'The value must be a boolean.',
                    );
                }

                if (
                    $type === SettingType::Integer
                    && ! is_int($value)
                ) {
                    $validator->errors()->add(
                        'value',
                        'The value must be an integer.',
                    );
                }

                if (
                    $type === SettingType::Decimal
                    && ! (
                        is_int($value)
                        || is_float($value)
                        || (
                            is_string($value)
                            && is_numeric($value)
                        )
                    )
                ) {
                    $validator->errors()->add(
                        'value',
                        'The value must be a decimal number.',
                    );
                }

                if (
                    $type === SettingType::String
                    && ! is_string($value)
                ) {
                    $validator->errors()->add(
                        'value',
                        'The value must be a string.',
                    );
                }

                // Json se serializa directamente en el servicio.
            },
        ];
    }
}
