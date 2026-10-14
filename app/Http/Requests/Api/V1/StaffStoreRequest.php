<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

/** Owner creates a staff login directly (StaffController@store). */
class StaffStoreRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'staff_profile_details' => ['nullable', 'array'],
            'rooms' => ['nullable', 'array'],
            'rooms.*' => ['integer', $this->roomRule()],
        ];
    }
}
