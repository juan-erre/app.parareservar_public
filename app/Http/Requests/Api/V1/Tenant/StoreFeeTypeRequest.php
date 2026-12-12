<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActiveStatus;
use App\Enums\FeeApplication;
use App\Enums\FeeCalculationType;
use App\Enums\FeeKind;
use App\Enums\PermissionName;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeeTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            PermissionName::FeeTypesCreate->value
        ) ?? false;
    }

    public function rules(): array
    {
        $entityId = app(TenantContext::class)->id();

        return [
            'name_es' => [
                'required',
                'string',
                'max:150',
            ],

            'name_en' => [
                'required',
                'string',
                'max:150',
            ],

            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('fee_types', 'code')
                    ->where('entity_id', $entityId),
            ],

            'type' => [
                'required',
                Rule::enum(FeeKind::class),
            ],

            'calculation_type' => [
                'required',
                Rule::enum(FeeCalculationType::class),
            ],

            'value' => [
                'required',
                'numeric',
                'min:0',
            ],

            'tax_rate' => [
                'required',
                'numeric',
                'min:0',
            ],

            'application' => [
                'required',
                Rule::enum(FeeApplication::class),
            ],

            'is_optional' => [
                'sometimes',
                'boolean',
            ],

            'status' => [
                'sometimes',
                Rule::enum(ActiveStatus::class),
            ],
        ];
    }
}