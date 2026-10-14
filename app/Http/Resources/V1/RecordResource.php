<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Generic read-only representation (compliance lists etc.): fillable attributes,
 * minus tenant/internal columns, with dates as ISO strings.
 */
class RecordResource extends JsonResource
{
    private const HIDDEN = ['nursery_id', 'token', 'password', 'share_token'];

    public function toArray($request): array
    {
        $attributes = collect($this->resource->only($this->resource->getFillable()))
            ->except(self::HIDDEN)
            ->map(fn ($value) => $value instanceof \DateTimeInterface ? $value->format(\DateTimeInterface::ATOM) : $value)
            ->all();

        return array_merge(['id' => $this->resource->getKey()], $attributes, [
            'created_at' => optional($this->resource->created_at)->toIso8601String(),
            'updated_at' => optional($this->resource->updated_at)->toIso8601String(),
        ]);
    }
}
