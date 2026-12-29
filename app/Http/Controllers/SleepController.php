<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Room;
use App\Models\Sleep;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SleepController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'sleep_children' => ['required', 'array', 'min:1'],
            'sleep_children.*' => ['integer', 'exists:children,id'],
            'sleep_date' => ['nullable', 'date'],
            'sleep_start_time' => ['nullable', 'date_format:H:i'],
            'sleep_end_time' => ['nullable', 'date_format:H:i'],
            'sleep_duration_hours' => ['nullable', 'integer', 'min:0'],
            'sleep_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'sleep_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['sleep_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $nurseryTimezone = $nursery->timezone ?? config('app.timezone');
        $startAt = $this->resolveSleepDateTime(
            $validated['sleep_date'] ?? null,
            $validated['sleep_start_time'] ?? null,
            true,
            $nurseryTimezone
        );
        $sleepDate = $startAt?->copy() ?? $this->resolveSleepDate($validated['sleep_date'] ?? null, $nurseryTimezone);
        $endAt = $this->resolveSleepDateTime(
            $validated['sleep_date'] ?? null,
            $validated['sleep_end_time'] ?? null,
            false,
            $nurseryTimezone
        );
        if ($startAt && $endAt && $endAt->lt($startAt)) {
            $endAt = $startAt->copy();
        }

        $targetSleepDate = !empty($validated['sleep_date'])
            ? Carbon::parse($validated['sleep_date'])->toDateString()
            : $this->resolveNurseryTodayDate($nursery);

        $alreadySleeping = Sleep::query()
            ->where('nursery_id', $nursery->id)
            ->whereNull('end_time')
            ->whereRaw(
                'DATE(COALESCE(sleeps.start_time, sleeps.sleep_date, sleeps.created_at)) = ?',
                [$targetSleepDate]
            )
            ->whereHas('children', function ($query) use ($childIds) {
                $query->whereIn('children.id', $childIds);
            })
            ->exists();

        if ($alreadySleeping) {
            return response()->json(['message' => 'One or more selected children are already sleeping.'], 422);
        }

        $duration = $this->resolveDurationMinutesFromRequest($validated, $startAt, $endAt);
        $createdIds = [];
        $activeSleeps = [];

        foreach ($childIds as $childId) {
            $sleep = Sleep::create([
                'nursery_id' => $nursery->id,
                'room_id' => $roomId,
                'user_id' => $user->id,
                'sleep_date' => $sleepDate,
                'start_time' => $startAt,
                'end_time' => $endAt,
                'duration_minutes' => $duration,
                'note' => $validated['sleep_note'] ?? null,
            ]);

            $sleep->children()->sync([$childId]);
            $createdIds[] = $sleep->id;

            if (!$sleep->end_time) {
                $activeStartedAt = $sleep->start_time ?? $sleep->sleep_date ?? $sleep->created_at;
                $activeSleeps[] = [
                    'child_id' => (int) $childId,
                    'id' => $sleep->id,
                    'start_date' => optional($activeStartedAt)->format('Y-m-d'),
                    'start_time' => optional($activeStartedAt)->format('H:i'),
                    'note' => $sleep->note,
                ];
            }

            if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
                app(StaffActionLogService::class)->log(
                    $nursery->id,
                    $user->id,
                    $roomId,
                    'created',
                    'sleep',
                    $sleep->id,
                    [$childId],
                    $sleep->start_time ?? $sleep->sleep_date ?? $sleep->created_at,
                    [
                        'note' => $sleep->note,
                        'start_time' => $sleep->start_time,
                        'end_time' => $sleep->end_time,
                    ]
                );
            }
        }

        return response()->json([
            'id' => $createdIds[0] ?? null,
            'ids' => $createdIds,
            'active_sleeps' => $activeSleeps,
            'message' => count($createdIds) > 1 ? 'Sleep saved for selected children.' : 'Sleep saved.',
        ]);
    }

    public function stopActive(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'sleep_children' => ['required', 'array', 'min:1'],
            'sleep_children.*' => ['integer', 'exists:children,id'],
            'sleep_date' => ['nullable', 'date'],
            'sleep_end_time' => ['nullable', 'date_format:H:i'],
            'sleep_note' => ['nullable', 'string', 'max:5000'],
            'sleep_context_date' => ['nullable', 'date'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['sleep_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $todayDate = $this->resolveNurseryTodayDate($nursery);
        if (!empty($validated['sleep_context_date']) && $validated['sleep_context_date'] !== $todayDate) {
            return response()->json(['message' => 'Stop Sleeping only works on today\'s date.'], 422);
        }

        $activeSleeps = Sleep::query()
            ->with(['children:id'])
            ->where('nursery_id', $nursery->id)
            ->whereNull('end_time')
            ->whereRaw(
                'DATE(COALESCE(sleeps.start_time, sleeps.sleep_date, sleeps.created_at)) = ?',
                [$todayDate]
            )
            ->whereHas('children', function ($query) use ($childIds) {
                $query->whereIn('children.id', $childIds);
            })
            ->get();

        if ($activeSleeps->isEmpty()) {
            return response()->json(['message' => 'No active sleep found for the selected child.'], 422);
        }

        $selectedChildLookup = array_fill_keys(array_map('intval', $childIds), true);
        foreach ($activeSleeps as $sleep) {
            $sharedUnselectedChildIds = $sleep->children
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => !isset($selectedChildLookup[$id]))
                ->values();

            if ($sharedUnselectedChildIds->isNotEmpty()) {
                return response()->json([
                    'message' => 'One active sleep is shared across multiple children. Please stop all linked children together or edit that sleep entry manually.',
                ], 422);
            }
        }

        $nurseryTimezone = $nursery->timezone ?? config('app.timezone');
        $endAt = $this->resolveSleepDateTime(
            $validated['sleep_date'] ?? null,
            $validated['sleep_end_time'] ?? null,
            true,
            $nurseryTimezone
        );
        $updatedIds = [];

        foreach ($activeSleeps as $sleep) {
            $startAt = $sleep->start_time ?? $sleep->sleep_date ?? $sleep->created_at;
            $resolvedEndAt = $endAt?->copy() ?? now();
            if ($startAt && $resolvedEndAt->lt($startAt)) {
                $resolvedEndAt = $startAt->copy();
            }

            $duration = $startAt ? max(0, (int) $startAt->diffInMinutes($resolvedEndAt, false)) : (int) ($sleep->duration_minutes ?? 0);
            $childIdsForLog = $sleep->children->pluck('id')->map(fn ($id) => (int) $id)->all();

            $sleep->update([
                'room_id' => $roomId ?? $sleep->room_id,
                'sleep_date' => $sleep->sleep_date ?? ($startAt ? $startAt->copy() : $resolvedEndAt->copy()),
                'end_time' => $resolvedEndAt,
                'duration_minutes' => $duration,
                'note' => $validated['sleep_note'] ?? $sleep->note,
            ]);

            $updatedIds[] = $sleep->id;

            if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
                app(StaffActionLogService::class)->log(
                    $nursery->id,
                    $user->id,
                    $sleep->room_id,
                    'updated',
                    'sleep',
                    $sleep->id,
                    $childIdsForLog,
                    $sleep->end_time ?? $sleep->updated_at,
                    [
                        'note' => $sleep->note,
                        'start_time' => $sleep->start_time,
                        'end_time' => $sleep->end_time,
                    ]
                );
            }
        }

        return response()->json([
            'ids' => $updatedIds,
            'stopped_child_ids' => array_values(array_map('intval', $childIds)),
            'message' => count($updatedIds) > 1 ? 'Sleep stopped for selected children.' : 'Sleep stopped.',
        ]);
    }

    public function update(Request $request, Sleep $sleep)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($sleep->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'sleep_children' => ['required', 'array', 'min:1'],
            'sleep_children.*' => ['integer', 'exists:children,id'],
            'sleep_date' => ['nullable', 'date'],
            'sleep_start_time' => ['nullable', 'date_format:H:i'],
            'sleep_end_time' => ['nullable', 'date_format:H:i'],
            'sleep_duration_hours' => ['nullable', 'integer', 'min:0'],
            'sleep_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'sleep_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['sleep_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $nurseryTimezone = $nursery->timezone ?? config('app.timezone');
        $sleepDate = $this->resolveSleepDate($validated['sleep_date'] ?? null, $nurseryTimezone);
        $startAt = $this->resolveSleepDateTime(
            $validated['sleep_date'] ?? null,
            $validated['sleep_start_time'] ?? null,
            false,
            $nurseryTimezone
        );
        $endAt = $this->resolveSleepDateTime(
            $validated['sleep_date'] ?? null,
            $validated['sleep_end_time'] ?? null,
            false,
            $nurseryTimezone
        );
        if ($startAt && $endAt && $endAt->lt($startAt)) {
            $endAt = $startAt->copy();
        }

        $duration = $this->resolveDurationMinutesFromRequest($validated, $startAt, $endAt);

        $sleep->update([
            'room_id' => $roomId,
            'sleep_date' => $sleepDate,
            'start_time' => $startAt,
            'end_time' => $endAt,
            'duration_minutes' => $duration,
            'note' => $validated['sleep_note'] ?? null,
        ]);

        $sleep->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'sleep',
                $sleep->id,
                $childIds,
                $sleep->end_time ?? $sleep->start_time ?? $sleep->updated_at,
                [
                    'note' => $sleep->note,
                    'start_time' => $sleep->start_time,
                    'end_time' => $sleep->end_time,
                ]
            );
        }

        return response()->json([
            'id' => $sleep->id,
            'message' => 'Sleep updated.',
        ]);
    }

    public function destroy(Sleep $sleep)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($sleep->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $sleep->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $sleep->room_id,
                'deleted',
                'sleep',
                $sleep->id,
                $childIds,
                $sleep->start_time ?? $sleep->sleep_date ?? $sleep->created_at,
                [
                    'note' => $sleep->note,
                    'start_time' => $sleep->start_time,
                    'end_time' => $sleep->end_time,
                ]
            );
        }

        $sleep->children()->detach();
        $sleep->delete();

        return response()->json(['message' => 'Sleep deleted.']);
    }

    private function resolveNursery($user)
    {
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if ($nursery && !$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        return $nursery;
    }

    private function resolveNurseryTodayDate($nursery): string
    {
        return Carbon::now($nursery->timezone ?? config('app.timezone'))->toDateString();
    }

    private function resolveSleepDate(?string $date, ?string $timezone = null): ?Carbon
    {
        return !empty($date) ? Carbon::parse($date, $timezone ?? config('app.timezone')) : null;
    }

    private function resolveSleepDateTime(
        ?string $date,
        ?string $time,
        bool $useCurrentWhenMissing = false,
        ?string $timezone = null
    ): ?Carbon
    {
        if (!$useCurrentWhenMissing && empty($date) && empty($time)) {
            return null;
        }

        $timezone = $timezone ?? config('app.timezone');
        $now = Carbon::now($timezone);
        $datePart = $date ?: $now->toDateString();
        $timePart = $time ?: ($useCurrentWhenMissing ? $now->format('H:i') : null);

        if ($timePart === null) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}", $timezone);
    }

    private function resolveDurationMinutesFromRequest(array $validated, ?Carbon $startAt, ?Carbon $endAt): int
    {
        if ($startAt && $endAt) {
            return max(0, (int) $startAt->diffInMinutes($endAt, false));
        }

        $manualDuration = (int) ($validated['sleep_duration_hours'] ?? 0) * 60 + (int) ($validated['sleep_duration_minutes'] ?? 0);

        if ($manualDuration > 0) {
            return $manualDuration;
        }

        return 0;
    }
}
