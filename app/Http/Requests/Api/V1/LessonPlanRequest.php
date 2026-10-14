<?php

namespace App\Http\Requests\Api\V1;

/** Same rules as LessonPlanController (curriculum folders). */
class LessonPlanRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'learning_framework' => ['nullable', 'string', 'max:120'],
            'learning_areas' => ['nullable', 'array'],
            'learning_areas.*' => ['string', 'max:120'],
            'curriculum_files' => ['nullable', 'array'],
            'curriculum_files.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,gif,webp,heic,heif,doc,docx,xls,xlsx'],
            'room_ids' => ['nullable', 'array'],
            'room_ids.*' => ['integer', $this->roomRule()],
        ];
    }
}
