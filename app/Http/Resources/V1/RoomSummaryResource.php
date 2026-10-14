<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;

class RoomSummaryResource extends JsonResource
{
    /**
     * Null-safe single room ({id, name} or null).
     */
    public static function from($room): ?array
    {
        return $room ? ['id' => $room->id, 'name' => $room->name] : null;
    }

    public function toArray($request): array
    {
        return self::from($this->resource) ?? [];
    }
}
