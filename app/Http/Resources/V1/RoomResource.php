<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Room */
class RoomResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_visible' => (bool) ($this->is_visible ?? true),
            'capacity' => $this->capacity,
            'age_group' => $this->age_group,
            'short_description' => $this->short_description,
            'notes' => $this->notes,
            'ratio_type' => $this->ratio_type,
            'ratio_teachers' => $this->ratio_teachers,
            'ratio_children' => $this->ratio_children,
            'ratio_time_from' => $this->ratio_time_from,
            'ratio_time_to' => $this->ratio_time_to,
            'ratio_time_teachers' => $this->ratio_time_teachers,
            'ratio_time_children' => $this->ratio_time_children,
            'children_count' => $this->whenCounted('children'),
            'staff_count' => $this->whenCounted('staff'),
        ];
    }
}
