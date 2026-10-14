<?php

namespace App\Http\Resources\V1;

use App\Support\Api\PublicFile;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class StaffResource extends JsonResource
{
    public function toArray($request): array
    {
        $viewer = $request->user();
        // HR details (NI number, address, ...) only for the nursery owner or the staff member themselves.
        $canSeeDetails = $viewer && ($viewer->role === 'nursery' || (int) $viewer->id === (int) $this->id);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'profile_image_url' => PublicFile::url($this->profile_image_path),
            'rooms' => RoomSummaryResource::collection($this->whenLoaded('rooms')),
            'dbs_expiry_date' => $this->when($canSeeDetails, fn () => optional($this->dbs_expiry_date)->toDateString()),
            'training_certificate_expiry_date' => $this->when($canSeeDetails, fn () => optional($this->training_certificate_expiry_date)->toDateString()),
            'staff_profile_details' => $this->when($canSeeDetails, fn () => $this->staff_profile_details ?? []),
        ];
    }
}
