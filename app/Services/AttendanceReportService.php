<?php

namespace App\Services;

use App\Models\Child;
use App\Models\Nursery;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceReportService
{
    /**
     * Builds AM/PM in/out times from existing "signs" events for a child.
     *
     * @return array<int, array{date:string, am_in:?string, am_out:?string, pm_in:?string, pm_out:?string}>
     */
    public function childRowsFromSigns(Nursery $nursery, Child $child, Carbon $startDate, Carbon $endDate): array
    {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();

        $events = DB::table('sign_child')
            ->join('signs', 'signs.id', '=', 'sign_child.sign_id')
            ->where('sign_child.child_id', $child->id)
            ->where('signs.nursery_id', $nursery->id)
            ->whereNotNull('signs.signed_at')
            ->whereBetween('signs.signed_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->orderBy('signs.signed_at')
            ->get([
                'signs.signed_at',
                'signs.sign_type',
            ]);

        $byDate = collect();
        foreach ($events as $row) {
            $at = Carbon::parse($row->signed_at);
            $dateKey = $at->toDateString();
            if (!$byDate->has($dateKey)) {
                $byDate->put($dateKey, collect());
            }
            $byDate->get($dateKey)->push(['at' => $at, 'type' => $row->sign_type]);
        }

        $rows = [];
        $cursor = $startDate->copy();
        while ($cursor->lte($endDate)) {
            $dateKey = $cursor->toDateString();
            /** @var Collection<int, array{at:Carbon,type:?string}> $dayEvents */
            $dayEvents = $byDate->get($dateKey, collect());

            $rows[] = [
                'date' => $dateKey,
                'am_in' => $this->firstTime($dayEvents, 'sign_in', true),
                'am_out' => $this->lastTime($dayEvents, 'sign_out', true),
                'pm_in' => $this->firstTime($dayEvents, 'sign_in', false),
                'pm_out' => $this->lastTime($dayEvents, 'sign_out', false),
            ];

            $cursor->addDay();
        }

        return $rows;
    }

    private function firstTime(Collection $events, string $type, bool $isAm): ?string
    {
        $filtered = $events->filter(function (array $event) use ($type, $isAm) {
            if (($event['type'] ?? null) !== $type) {
                return false;
            }
            $hour = (int) $event['at']->format('H');
            return $isAm ? $hour < 12 : $hour >= 12;
        });

        $first = $filtered->sortBy(fn ($e) => $e['at'])->first();
        return $first ? $first['at']->format('H:i') : null;
    }

    private function lastTime(Collection $events, string $type, bool $isAm): ?string
    {
        $filtered = $events->filter(function (array $event) use ($type, $isAm) {
            if (($event['type'] ?? null) !== $type) {
                return false;
            }
            $hour = (int) $event['at']->format('H');
            return $isAm ? $hour < 12 : $hour >= 12;
        });

        $last = $filtered->sortByDesc(fn ($e) => $e['at'])->first();
        return $last ? $last['at']->format('H:i') : null;
    }
}

