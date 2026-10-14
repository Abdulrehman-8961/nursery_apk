<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\StaffAttendanceSession */
class StaffAttendanceSessionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'staff_user_id' => $this->staff_user_id,
            'staff_name' => $this->staff_name,
            'room' => $this->whenLoaded('room', fn () => RoomSummaryResource::from($this->room)),
            'session_date' => optional($this->session_date)->toDateString(),
            'period' => $this->period,
            'sequence' => $this->sequence,
            'checked_in_at' => optional($this->checked_in_at)->toIso8601String(),
            'checked_out_at' => optional($this->checked_out_at)->toIso8601String(),
            'is_open' => $this->checked_in_at && !$this->checked_out_at,
            'note' => $this->note,
        ];
    }
}
