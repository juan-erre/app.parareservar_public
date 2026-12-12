<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActivitySessionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivitySessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(\App\Tenancy\TenantContext::class)->id();

        return [
            'venue_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('venues', 'id')
                    ->where(fn ($query) => $query->where('entity_id', $tenantId)),
            ],

            'starts_at' => [
                'sometimes',
                'date',
            ],

            'ends_at' => [
                'sometimes',
                'date',
            ],

            'sales_start_at' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'sales_end_at' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'capacity' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
            ],

            'status' => [
                'sometimes',
                Rule::enum(ActivitySessionStatus::class),
            ],
        ];
    }
}