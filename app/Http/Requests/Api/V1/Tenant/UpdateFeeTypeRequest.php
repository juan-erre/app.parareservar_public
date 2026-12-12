<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActiveStatus;
use App\Enums\FeeApplication;
use App\Enums\FeeCalculationType;
use App\Enums\FeeKind;
use App\Enums\PermissionName;
use App\Models\FeeType;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFeeTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $feeType = $this->route('feeType');

        return $feeType instanceof FeeType
            && $this->user()?->can(
                PermissionName::FeeTypesUpdate->value
            ) === true;
    }

    public function rules(): array
    {
        $entityId = app(TenantContext::class)->id();
        $feeType = $this->route('feeType');

        return [
            'name_es' => [
                'sometimes',
                'string',
                'max:150',
            ],

            'name_en' => [
                'sometimes',
                'string',
                'max:150',
            ],

            'code' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('fee_types', 'code')
                    ->where('entity_id', $entityId)
                    ->ignore($feeType?->id),
            ],

            'type' => [
                'sometimes',
                Rule::enum(FeeKind::class),
            ],

            'calculation_type' => [
                'sometimes',
                Rule::enum(FeeCalculationType::class),
            ],

            'value' => [
                'sometimes',
                'numeric',
                'min:0',
            ],

            'tax_rate' => [
                'sometimes',
                'numeric',
                'min:0',
            ],

            'application' => [
                'sometimes',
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