<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActivityStatus;
use App\Enums\BookingType;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('activities.create') ?? false;
    }

    public function rules(): array
    {
        $entityId = app(TenantContext::class)->id();

        return [
            'name_es' => [
                'required',
                'string',
                'max:200',
            ],

            'name_en' => ['prohibited'],
            'slug' => ['prohibited'],
            'short_description_en' => ['prohibited'],
            'description_en' => ['prohibited'],
            'visibility' => ['prohibited'],
            'published_at' => ['prohibited'],
            'entity_id' => ['prohibited'],
            'starts_at' => ['prohibited'],
            'ends_at' => ['prohibited'],

            'short_description_es' => [
                'nullable',
                'string',
                'max:500',
            ],

            'description_es' => [
                'nullable',
                'string',
            ],

            'image' => [
                'nullable',
                'string',
                'max:255',
            ],

            'publication_url' => [
                'nullable',
                'url',
                'max:500',
            ],

            'performer' => [
                'nullable',
                'string',
                'max:255',
            ],

            'booking_type' => [
                'required',
                Rule::enum(BookingType::class),
            ],

            'status' => [
                'required',
                Rule::enum(ActivityStatus::class)
                    ->except([ActivityStatus::Archived]),
            ],

            'category_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'category_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('activity_categories', 'id')
                    ->where('status', 'active')
                    ->where('entity_id', $entityId),
            ],

        ];
    }

}

