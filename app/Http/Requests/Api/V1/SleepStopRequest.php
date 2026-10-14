<?php

namespace App\Http\Requests\Api\V1;

class SleepStopRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'child_ids' => ['required', 'array', 'min:1'],
            'child_ids.*' => ['integer', 'distinct', $this->childRule()],
            'room_id' => ['nullable', 'integer', $this->roomRule()],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
