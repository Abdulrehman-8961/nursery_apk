<?php

namespace App\Services;

use App\Models\ChildAttendanceSession;
use App\Models\StaffAttendanceSession;
use Carbon\Carbon;

class AttendanceLogService
{
    public function checkInChild(int $nurseryId, int $childId, ?int $roomId, ?int $recordedByUserId, Carbon $at, string $period, ?string $note = null): ChildAttendanceSession
    {
        $session = ChildAttendanceSession::updateOrCreate(
            [
                'child_id' => $childId,
                'session_date' => $at->toDateString(),
                'period' => $period,
            ],
            [
                'nursery_id' => $nurseryId,
                'room_id' => $roomId,
                'recorded_by_user_id' => $recordedByUserId,
                'checked_in_at' => $at,
                'note' => $note,
            ]
        );

        if (!$session->checked_out_at || $session->checked_out_at->lt($at)) {
            // Leave checked_out_at as-is; check-out is explicit.
        }

        return $session;
    }

    public function checkOutChild(int $nurseryId, int $childId, ?int $roomId, ?int $recordedByUserId, Carbon $at, string $period, ?string $note = null): ChildAttendanceSession
    {
        return ChildAttendanceSession::updateOrCreate(
            [
                'child_id' => $childId,
                'session_date' => $at->toDateString(),
                'period' => $period,
            ],
            [
                'nursery_id' => $nurseryId,
                'room_id' => $roomId,
                'recorded_by_user_id' => $recordedByUserId,
                'checked_out_at' => $at,
                'note' => $note,
            ]
        );
    }

    public function checkInStaff(int $nurseryId, int $staffUserId, ?int $roomId, ?int $recordedByUserId, Carbon $at, string $period, ?string $note = null): StaffAttendanceSession
    {
        $latest = StaffAttendanceSession::query()
            ->where('staff_user_id', $staffUserId)
            ->whereDate('session_date', $at->toDateString())
            ->where('period', $period)
            ->orderByDesc('sequence')
            ->orderByDesc('id')
            ->first();

        if ($latest && $latest->checked_in_at && !$latest->checked_out_at) {
            return $latest;
        }

        return StaffAttendanceSession::create([
            'nursery_id' => $nurseryId,
            'room_id' => $roomId,
            'staff_user_id' => $staffUserId,
            'recorded_by_user_id' => $recordedByUserId,
            'session_date' => $at->toDateString(),
            'period' => $period,
            'sequence' => ((int) ($latest?->sequence ?? 0)) + 1,
            'checked_in_at' => $at,
            'note' => $note,
        ]);
    }

    public function checkOutStaff(int $nurseryId, int $staffUserId, ?int $roomId, ?int $recordedByUserId, Carbon $at, string $period, ?string $note = null): StaffAttendanceSession
    {
        $session = StaffAttendanceSession::query()
            ->where('staff_user_id', $staffUserId)
            ->whereDate('session_date', $at->toDateString())
            ->where('period', $period)
            ->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')
            ->orderByDesc('sequence')
            ->orderByDesc('id')
            ->first();

        if (!$session) {
            return StaffAttendanceSession::create([
                'nursery_id' => $nurseryId,
                'room_id' => $roomId,
                'staff_user_id' => $staffUserId,
                'recorded_by_user_id' => $recordedByUserId,
                'session_date' => $at->toDateString(),
                'period' => $period,
                'sequence' => 1,
                'checked_out_at' => $at,
                'note' => $note,
            ]);
        }

        $session->update([
            'nursery_id' => $nurseryId,
            'room_id' => $roomId ?: $session->room_id,
            'recorded_by_user_id' => $recordedByUserId,
            'checked_out_at' => $at,
            'note' => $note,
        ]);

        return $session;
    }
}
