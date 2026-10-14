<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

/** Same rules as CalendarController. */
class CalendarEventRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'priority' => ['required', Rule::in(['high', 'medium', 'low'])],
            'category' => ['required', Rule::in(['general', 'compliance', 'funding', 'child_review', 'fire_safety', 'outing'])],
            'description' => ['nullable', 'string', 'max:3000'],
            'link_url' => ['nullable', 'string', 'max:1000'],
            'reminder_days_before' => ['nullable', 'integer', 'min:0', 'max:365'],
        ];
    }
}
