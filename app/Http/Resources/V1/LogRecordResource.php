<?php

namespace App\Http\Resources\V1;

use App\Support\Api\PublicFile;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A daily-log record (bottle, sleep, sign in/out, ...).
 *
 * "values" is keyed by the same API field names accepted by POST/PUT /logs/{module},
 * so the app can prefill an edit form directly. "attributes" is the raw stored record.
 */
class LogRecordResource extends JsonResource
{
    private const INTERNAL = ['nursery_id', 'room_id', 'user_id', 'image_paths', 'file_path'];

    public function __construct(Model $resource, private array $module)
    {
        parent::__construct($resource);
    }

    public static function forModule(array $module, iterable $records): array
    {
        return collect($records)
            ->map(fn (Model $record) => (new self($record, $module))->resolve())
            ->values()
            ->all();
    }

    public function toArray($request): array
    {
        $record = $this->resource;
        $timeField = $this->module['time_field'];
        $time = $record->{$timeField} ?: $record->created_at;
        $children = $record->relationLoaded('children') ? $record->children : collect();

        return [
            'id' => $record->id,
            'module' => $this->module['key'],
            'module_label' => $this->module['label'],
            'title' => trim($children->pluck('name')->filter()->implode(', ') . ' · ' . $this->module['label'], ' ·'),
            'time' => $time instanceof CarbonInterface ? $time->toIso8601String() : null,
            'room' => $record->relationLoaded('room') ? RoomSummaryResource::from($record->room) : null,
            'user' => $record->relationLoaded('user') && $record->user
                ? ['id' => $record->user->id, 'name' => $record->user->name]
                : null,
            'children' => $children->map(fn ($child) => [
                'id' => $child->id,
                'name' => $child->name,
                'photo_url' => PublicFile::url($child->photo_path),
            ])->values(),
            'values' => $this->values($record),
            'attributes' => collect($record->only($record->getFillable()))
                ->except(self::INTERNAL)
                ->map(fn ($value) => $value instanceof CarbonInterface ? $value->toIso8601String() : $value)
                ->all(),
            'images' => PublicFile::list($record->image_paths ?? []),
            'file' => $record->file_path ? [
                'name' => $record->original_name ?? basename($record->file_path),
                'mime_type' => $record->mime_type,
                'size' => $record->file_size,
                'url' => PublicFile::url($record->file_path),
            ] : null,
            'created_at' => optional($record->created_at)->toIso8601String(),
            'updated_at' => optional($record->updated_at)->toIso8601String(),
        ];
    }

    private function values(Model $record): array
    {
        $timeValue = $record->{$this->module['time_field']};
        $fillable = $record->getFillable();
        $values = [
            'room_id' => $record->room_id,
            'child_ids' => $record->relationLoaded('children') ? $record->children->pluck('id')->map(fn ($id) => (int) $id)->values() : [],
        ];

        foreach ($this->module['fields'] as $key => $field) {
            if (array_key_exists($key, $values) || in_array($key, ['images', 'remove_images', 'file'], true)) {
                continue;
            }

            if (in_array($key, ['duration_hours', 'duration_minutes'], true) && in_array('duration_minutes', $fillable, true)) {
                $minutes = (int) $record->duration_minutes;
                $values[$key] = $key === 'duration_hours' ? intdiv($minutes, 60) : $minutes % 60;
                continue;
            }

            if ($key === 'date' && !in_array($field['attribute'], $fillable, true)) {
                $values[$key] = $timeValue instanceof CarbonInterface ? $timeValue->toDateString() : null;
                continue;
            }

            if ($key === 'time' && !in_array($field['attribute'], $fillable, true)) {
                $values[$key] = $timeValue instanceof CarbonInterface ? $timeValue->format('H:i') : null;
                continue;
            }

            if (!$field['attribute'] || !in_array($field['attribute'], $fillable, true)) {
                $values[$key] = null;
                continue;
            }

            $value = $record->{$field['attribute']};
            $values[$key] = match (true) {
                $value instanceof CarbonInterface && $field['type'] === 'time' => $value->format('H:i'),
                $value instanceof CarbonInterface && $field['type'] === 'date' => $value->toDateString(),
                $value instanceof CarbonInterface => $value->toIso8601String(),
                default => $value,
            };
        }

        return $values;
    }
}
