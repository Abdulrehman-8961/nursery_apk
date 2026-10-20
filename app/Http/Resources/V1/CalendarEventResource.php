<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\CalendarEvent */
class CalendarEventResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'key' => 'manual-' . $this->id,
            'source' => 'manual',
            'title' => $this->title,
            'starts_on' => optional($this->starts_on)->toDateString(),
            'ends_on' => optional($this->ends_on)->toDateString(),
            'priority' => $this->priority,
            'category' => $this->category,
            'description' => $this->description,
            'link_url' => $this->link_url,
            'reminder_days_before' => $this->reminder_days_before,
            'completed' => (bool) $this->completed_at,
            'completed_at' => optional($this->completed_at)->toIso8601String(),
            'created_by' => $this->created_by,
        ];
    }
}
