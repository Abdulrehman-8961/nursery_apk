<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

class ScheduleSlotRequest extends ApiRequest
{
    public function rules(): array
    {
        $isCreate = $this->isMethod('POST');

        return [
            'date' => [$isCreate ? 'required' : 'prohibited', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'title' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer', Rule::exists('users', 'id')->where('nursery_id', $this->nurseryId())],
        ];
    }
}
