<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActivityStatus;
use App\Enums\BookingType;
use App\Models\Activity;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity instanceof Activity
            && ($this->user()?->can('update', $activity) ?? false);
    }

    public function rules(): array
    {
        $activity = $this->route('activity');
        $entityId = app(TenantContext::class)->id();

        return [
            'name_es' => [
                'sometimes',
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
                'sometimes',
                'nullable',
                'string',
                'max:500',
            ],

            'description_es' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'image' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'publication_url' => [
                'sometimes',
                'nullable',
                'url',
                'max:500',
            ],

            'performer' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'booking_type' => [
                'sometimes',
                'required',
                Rule::enum(BookingType::class),
            ],

            'status' => [
                'sometimes',
                'required',
                Rule::enum(ActivityStatus::class),
            ],

            'category_ids' => ['sometimes', 'array'],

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

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Activity $activity */
                $activity = $this->route('activity');

                if (
                    $this->input('status') === ActivityStatus::Archived->value
                    && ! $activity->reservations()->exists()
                    && ! $activity->tickets()->exists()
                ) {
                    $validator->errors()->add(
                        'status',
                        'Solo se pueden archivar actividades que tengan reservas o entradas.',
                    );
                }
            },
        ];
    }
}
