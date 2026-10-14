<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

/**
 * cells[{day_of_week 1-7}][{category_id}] = {content, learning_areas[], activity, custom_activity, responsible_user_id}
 */
class WeeklyPlanSaveRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'weekly_plan_id' => ['required', 'integer', Rule::exists('weekly_plans', 'id')->where('nursery_id', $this->nurseryId())],
            'cells' => ['required', 'array'],
            'cells.*' => ['array'],
            'cells.*.*.content' => ['nullable', 'string', 'max:5000'],
            'cells.*.*.learning_areas' => ['nullable', 'array'],
            'cells.*.*.learning_areas.*' => ['string', 'max:120'],
            'cells.*.*.activity' => ['nullable', 'string', 'max:120'],
            'cells.*.*.custom_activity' => ['nullable', 'string', 'max:120'],
            'cells.*.*.responsible_user_id' => ['nullable', 'integer'],
        ];
    }
}
