<?php

namespace App\Services;

use App\Models\StaffActionLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;

class StaffActionLogService
{
    /**
     * @param array<int,int> $childIds
     * @param array<string,mixed> $meta
     */
    public function log(
        int $nurseryId,
        int $userId,
        ?int $roomId,
        string $action,
        string $entityType,
        ?int $entityId,
        array $childIds = [],
        $occurredAt = null,
        array $meta = []
    ): StaffActionLog {
        $meta = Arr::only($meta, [
            'summary',
            'title',
            'body',
            'note',
            'extra_note',
            'type',
            'food_item',
            'menu_type',
            'reaction',
            'quantity',
            'unit',
            'start_time',
            'end_time',
            'sign_type',
            'staff_only',
        ]);

        foreach (['start_time', 'end_time'] as $dateField) {
            $meta[$dateField] = $this->normalizeMetaDateValue($meta[$dateField] ?? null);
        }

        $meta += ['_v' => 1];

        return StaffActionLog::create([
            'nursery_id' => $nurseryId,
            'user_id' => $userId,
            'room_id' => $roomId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'child_ids' => array_values(array_map('intval', $childIds)),
            'occurred_at' => $occurredAt,
            'meta' => $meta,
        ]);
    }

    private function normalizeMetaDateValue($value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_string($value)) {
            $value = trim($value);

            return $value !== '' ? $value : null;
        }

        return null;
    }
}
