<?php

namespace App\Http\Requests\Api\V1\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivitySessionRequest extends FormRequest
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
                'nullable',
                'integer',
                Rule::exists('venues', 'id')
                    ->where(fn ($query) => $query->where('entity_id', $tenantId)),
            ],

            'starts_at' => [
                'required',
                'date',
            ],

            'ends_at' => [
                'required',
                'date',
                'after:starts_at',
            ],

            'sales_start_at' => [
                'nullable',
                'date',
            ],

            'sales_end_at' => [
                'nullable',
                'date',
                'after:sales_start_at',
            ],

            'capacity' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }
}