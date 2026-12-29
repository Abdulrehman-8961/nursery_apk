<?php

namespace App\Http\Requests\Api\V1;

/**
 * Mirrors RoomController's rules. On update every field is optional; missing fields keep
 * their current value (the controller merges them before calling the web action).
 */
class RoomRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normaliseBooleans(['is_visible']);
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name' => \App\Support\RoomName::rules(
                \App\Support\Api\CurrentNursery::id(),
                optional($this->route('room'))->id,
                $required
            ),
            'is_visible' => ['nullable', 'boolean'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'age_group' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'ratio_type' => ['nullable', 'string', 'in:by_time,without_time'],
            'ratio_teachers' => ['nullable', 'integer', 'min:1', 'max:200'],
            'ratio_children' => ['nullable', 'integer', 'min:1', 'max:500'],
            'ratio_time_from' => ['nullable', 'date_format:H:i'],
            'ratio_time_to' => ['nullable', 'date_format:H:i'],
            'ratio_time_teachers' => ['nullable', 'integer', 'min:1', 'max:200'],
            'ratio_time_children' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }
}
