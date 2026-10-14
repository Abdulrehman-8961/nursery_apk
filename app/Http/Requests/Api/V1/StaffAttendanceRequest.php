<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

/** Staff sign in / sign out (StaffRecordsController@storeAttendance). Staff may only sign themselves. */
class StaffAttendanceRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        if (!$this->filled('staff_user_id') && $this->user()?->role === 'staff') {
            $this->merge(['staff_user_id' => $this->user()->id]);
        }
    }

    public function rules(): array
    {
        return [
            'staff_user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('nursery_id', $this->nurseryId())->where('role', 'staff')],
            'room_id' => ['required', 'integer', $this->roomRule()],
            'period' => ['required', 'in:am,pm'],
            'action' => ['required', 'in:check_in,check_out'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
