<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\PermissionName;
use App\Enums\PlanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            PermissionName::BillingManage->value,
        ) ?? false;
    }

    public function rules(): array
    {
        return [
            'plan_id' => [
                'required',
                'integer',
                Rule::exists('plans', 'id')
                    ->where('slug', 'free')
                    ->where('status', PlanStatus::Active->value)
                    ->whereNull('deleted_at'),
            ],
        ];
    }
}
