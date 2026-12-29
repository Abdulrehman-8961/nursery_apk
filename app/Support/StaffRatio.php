<?php

namespace App\Support;

use App\Models\StaffAttendanceSession;
use Illuminate\Support\Collection;

/**
 * The one staff-to-children ratio check used by the dashboard's top card and Rooms Overview,
 * so both always say the same thing. Staff count = staff signed in (Staff Sign In / Out);
 * children count = children signed in. With no children in, there is nothing to warn about.
 */
final class StaffRatio
{
    /** Ids of staff signed in and not yet signed out on the given day (default: today). */
    public static function signedInStaffIds($nursery, ?string $date = null): Collection
    {
        $date = $date ?: now($nursery->timezone ?: config('app.timezone'))->toDateString();

        return StaffAttendanceSession::query()
            ->where('nursery_id', $nursery->id)
            ->whereDate('session_date', $date)
            ->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')
            ->pluck('staff_user_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    /** Children allowed per adult for a room (e.g. 1:3 gives 3.0), or null when not set. */
    public static function allowedFor($room): ?float
    {
        if (!$room || (int) $room->ratio_teachers <= 0 || (int) $room->ratio_children <= 0) {
            return null;
        }

        return (int) $room->ratio_children / (int) $room->ratio_teachers;
    }

    /**
     * @return array{label: string, status: string, tone: string, good: bool, problem: ?string, issue: ?string}
     *   label: the big text ("1:4", "No staff", "No children in yet"); status/tone: the chip;
     *   problem: the red banner sentence; issue: the short Rooms Overview warning.
     */
    public static function check(int $present, int $staff, ?float $allowed = null, ?string $roomName = null): array
    {
        if ($present === 0) {
            return ['label' => 'No children in yet', 'status' => '', 'tone' => 'good', 'good' => true, 'problem' => null, 'issue' => null];
        }

        $where = $roomName ? ' in ' . $roomName : '';
        $children = $present . ' ' . ($present === 1 ? 'child' : 'children');

        if ($staff === 0) {
            return [
                'label' => 'No staff',
                'status' => 'Review',
                'tone' => 'warning',
                'good' => false,
                'problem' => 'No staff signed in' . $where . ' with ' . $children . ' present.',
                'issue' => 'Ratio issue – no staff',
            ];
        }

        $ratio = $present / $staff;
        $label = '1:' . self::number($ratio);

        if ($allowed !== null && $ratio > $allowed) {
            return [
                'label' => $label,
                'status' => 'Review',
                'tone' => 'warning',
                'good' => false,
                'problem' => 'Too few staff' . $where . ': 1 adult to ' . self::number($ratio) . ' children (allowed 1 to ' . self::number($allowed) . ').',
                'issue' => 'Ratio issue – too few staff',
            ];
        }

        return ['label' => $label, 'status' => 'Good', 'tone' => 'good', 'good' => true, 'problem' => null, 'issue' => null];
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1), '0'), '.');
    }
}
