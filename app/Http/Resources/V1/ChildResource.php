<?php

namespace App\Http\Resources\V1;

use App\Support\Api\PublicFile;
use Illuminate\Http\Resources\Json\JsonResource;

/** List / summary representation of a child. @mixin \App\Models\Child */
class ChildResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'room_id' => $this->room_id,
            'room' => $this->whenLoaded('room', fn () => RoomSummaryResource::from($this->room)),
            'photo_url' => PublicFile::url($this->photo_path),
            'date_of_birth' => optional($this->date_of_birth)->toDateString(),
            'age' => $this->age,
            'gender' => $this->gender,
            'parent_name' => $this->parent_name,
            'parent_email' => $this->parent_email,
            'parent_phone' => $this->parent_phone,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_contact_phone' => $this->emergency_contact_phone,
            'medical_alerts' => $this->medicalAlertSummary(),
        ];
    }
}
