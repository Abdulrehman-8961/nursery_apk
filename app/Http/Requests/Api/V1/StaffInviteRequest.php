<?php

namespace App\Http\Requests\Api\V1;

class StaffInviteRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'rooms' => ['required', 'array', 'min:1'],
            'rooms.*' => ['integer', $this->roomRule()],
        ];
    }
}
