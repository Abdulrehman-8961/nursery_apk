<?php

namespace App\Http\Requests\Api\V1;

/** Partial update; omitted fields keep their value (merged before StaffController@update). */
class StaffUpdateRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'dbs_expiry_date' => ['nullable', 'date'],
            'training_certificate_expiry_date' => ['nullable', 'date'],
            'staff_profile_details' => ['nullable', 'array'],
            'rooms' => ['nullable', 'array'],
            'rooms.*' => ['integer', $this->roomRule()],
        ];
    }
}
