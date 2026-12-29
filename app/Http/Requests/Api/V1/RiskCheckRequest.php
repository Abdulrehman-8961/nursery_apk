<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

/**
 * Weekly tick (RiskAssessmentController@upsert) or daily tick (RiskAssessmentDailyController@upsert),
 * chosen by the {type} route parameter.
 */
class RiskCheckRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normaliseBooleans(['checked', 'ticked']);
    }

    public function rules(): array
    {
        $item = ['required', 'integer', Rule::exists('risk_assessment_items', 'id')->where('nursery_id', $this->nurseryId())];

        if ($this->route('type') === 'daily') {
            return [
                'item_id' => $item,
                'assessed_on' => ['nullable', 'date_format:Y-m-d'],
                'room_id' => ['nullable', 'integer', $this->roomRule()],
                'ticked' => ['required', 'boolean'],
                'note' => ['nullable', 'string', 'max:2000'],
            ];
        }

        return [
            'item_id' => $item,
            'week_start_date' => ['required', 'date_format:Y-m-d'],
            // Like the website: a day tick, an "Action Taken" note, or both.
            'day' => ['nullable', 'in:mon,tue,wed,thu,fri'],
            'checked' => ['nullable', 'required_with:day', 'boolean'],
            'action_taken' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
