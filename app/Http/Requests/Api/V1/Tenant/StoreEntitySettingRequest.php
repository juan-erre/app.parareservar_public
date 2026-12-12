<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\SettingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreEntitySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $entity = $this->route('entity');

        return [
            'section' => [
                'nullable',
                'string',
                'max:50',
            ],

            'key' => [
                'required',
                'string',
                'max:100',
                Rule::unique('entity_settings', 'key')
                    ->where(
                        fn ($query) => $query->where(
                            'entity_id',
                            $entity->id,
                        ),
                    ),
            ],

            'value' => [
                'nullable',
            ],

            'type' => [
                'required',
                Rule::enum(SettingType::class),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateValueType($validator);
            },
        ];
    }

    private function validateValueType(
        Validator $validator,
    ): void {
        if (
            ! $this->has('value')
            || $this->input('value') === null
        ) {
            return;
        }

        $type = SettingType::tryFrom(
            (string) $this->input('type'),
        );

        if ($type === null) {
            return;
        }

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

        // Para Json se aceptan arrays, objetos convertidos a arrays,
        // cadenas y valores escalares. El servicio los serializa.
    }
}
