<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\PermissionName;
use App\Enums\PlanStatus;
use App\Models\Subscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $subscription = $this->route('subscription');

        return $subscription instanceof Subscription
            && $this->user()?->can(
                PermissionName::BillingManage->value,
            ) === true;
    }

    public function rules(): array
    {
        return [
            'plan_id' => [
                'sometimes',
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
