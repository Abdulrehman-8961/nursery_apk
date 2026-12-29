<?php

namespace App\Services;

use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\RotaShift;
use App\Models\StaffAttendanceSession;
use App\Models\User;
use App\Support\KioskStatus;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Section 8: staff rota and live ratios.
 *
 * Ratios: a room's own ratio (Rooms > ratio) when it is set; otherwise the EYFS minimum by each
 * child's age (under 2: 1 adult to 3, 2-year-olds: 1 to 5, 3 and over: 1 to 8).
 */
class StaffRota
{
    public const EYFS = [[0, 2, 3], [2, 3, 5], [3, 99, 8]];

    /** Monday of the week that holds [date]. */
    public static function weekStart(?string $date, string $timezone): Carbon
    {
        $day = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? Carbon::parse($date) : Carbon::now($timezone);

        return $day->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    public static function staff(Nursery $nursery): Collection
    {
        return User::where('nursery_id', $nursery->id)->where('role', 'staff')->with('rooms:id,name')->orderBy('name')->get(['id', 'name', 'email']);
    }

    public static function rooms(Nursery $nursery): Collection
    {
        return Room::where('nursery_id', $nursery->id)->visible()->orderBy('name')->get();
    }

    public static function shifts(Nursery $nursery, Carbon $from, Carbon $to): Collection
    {
        return RotaShift::with(['user:id,name', 'room:id,name'])
            ->where('nursery_id', $nursery->id)
            ->whereBetween('shift_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('shift_date')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Staff needed for these children in [room]: the room's ratio when set, otherwise EYFS by age.
     * [at] (H:i) uses the room's time-of-day ratio (e.g. lunch) when it falls inside it.
     */
    public static function required(Room $room, Collection $children, ?string $at = null, ?Carbon $onDate = null): int
    {
        if ($children->isEmpty()) {
            return 0;
        }

        $teachers = (int) $room->ratio_teachers;
        $perGroup = (int) $room->ratio_children;
        if ($at && $room->ratio_time_from && $room->ratio_time_to && (int) $room->ratio_time_teachers > 0 && (int) $room->ratio_time_children > 0
            && substr((string) $room->ratio_time_from, 0, 5) <= $at && substr((string) $room->ratio_time_to, 0, 5) > $at) {
            $teachers = (int) $room->ratio_time_teachers;
            $perGroup = (int) $room->ratio_time_children;
        }
        if ($teachers > 0 && $perGroup > 0) {
            return (int) ceil($children->count() * $teachers / $perGroup);
        }

        $onDate ??= now();
        $need = 0.0;
        foreach ($children as $child) {
            $age = $child->date_of_birth ? Carbon::parse($child->date_of_birth)->diffInYears($onDate) : 3;
            foreach (self::EYFS as [$min, $max, $ratio]) {
                if ($age >= $min && $age < $max) {
                    $need += 1 / $ratio;
                    break;
                }
            }
        }

        // Small rounding guard so 3 under-2s need exactly 1 adult.
        return (int) ceil(round($need, 6));
    }

    public static function ratioText(Room $room): string
    {
        if ((int) $room->ratio_teachers > 0 && (int) $room->ratio_children > 0) {
            return $room->ratio_teachers . ':' . $room->ratio_children;
        }

        return 'EYFS by age (under 2 1:3, age 2 1:5, 3+ 1:8)';
    }

    /** Children booked into [room] on [date] for the morning (AM) and afternoon (PM). */
    public static function bookedChildren(Room $room, Carbon $date): array
    {
        $weekday = strtolower($date->format('D'));
        $children = Child::where('room_id', $room->id)->get();
        // Plain dates, so the server and nursery timezones cannot move a day.
        $day = $date->toDateString();
        $inPeriod = fn (Child $child) => (!$child->booking_period_from || $child->booking_period_from->toDateString() <= $day)
            && (!$child->booking_period_to || $child->booking_period_to->toDateString() >= $day);
        $has = fn (Child $child, string $session) => (bool) $child->{'booking_' . $session} && in_array($weekday, (array) ($child->{'booking_' . $session . '_days'} ?? []), true);

        $am = $children->filter(fn (Child $c) => $inPeriod($c) && ($has($c, 'full_day') || $has($c, 'morning')))->values();
        $pm = $children->filter(fn (Child $c) => $inPeriod($c) && ($has($c, 'full_day') || $has($c, 'afternoon')))->values();

        return ['am' => $am, 'pm' => $pm];
    }

    /**
     * The rota week: per room and day, booked children and planned staff for the morning (10:00)
     * and afternoon (14:00), with how many staff the ratio needs.
     */
    public static function cover(Nursery $nursery, Carbon $weekStart, Collection $shifts): array
    {
        $rows = [];
        foreach (self::rooms($nursery) as $room) {
            $days = [];
            foreach (CarbonPeriod::create($weekStart, $weekStart->copy()->addDays(6)) as $date) {
                $booked = self::bookedChildren($room, $date);
                $dayShifts = $shifts->filter(fn (RotaShift $s) => $s->room_id === $room->id && $s->shift_date->isSameDay($date));
                $cell = [];
                foreach (['am' => '10:00', 'pm' => '14:00'] as $part => $time) {
                    $planned = $dayShifts->filter(fn (RotaShift $s) => $s->covers($time))->pluck('user_id')->unique()->count();
                    $need = self::required($room, $booked[$part], $time, $date);
                    $cell[$part] = ['children' => $booked[$part]->count(), 'planned' => $planned, 'needed' => $need, 'short' => max(0, $need - $planned)];
                }
                $days[$date->toDateString()] = $cell;
            }
            $rows[] = ['room' => $room, 'days' => $days];
        }

        return $rows;
    }

    /** Copy last week's shifts into this week (skipping staff who already have a shift that day). */
    public static function copyPreviousWeek(Nursery $nursery, Carbon $weekStart, ?User $by): int
    {
        $previous = self::shifts($nursery, $weekStart->copy()->subWeek(), $weekStart->copy()->subDay());
        $existing = self::shifts($nursery, $weekStart, $weekStart->copy()->addDays(6))
            ->map(fn (RotaShift $s) => $s->user_id . '|' . $s->shift_date->toDateString())->flip();
        $copied = 0;

        DB::transaction(function () use ($previous, $existing, $nursery, $by, &$copied) {
            foreach ($previous as $shift) {
                $date = $shift->shift_date->copy()->addWeek()->toDateString();
                if ($existing->has($shift->user_id . '|' . $date)) {
                    continue;
                }
                RotaShift::create([
                    'nursery_id' => $nursery->id, 'user_id' => $shift->user_id, 'room_id' => $shift->room_id,
                    'shift_date' => $date, 'start_time' => $shift->start_time, 'end_time' => $shift->end_time,
                    'break_minutes' => $shift->break_minutes, 'note' => $shift->note, 'created_by' => $by?->id,
                ]);
                $copied++;
            }
        });

        return $copied;
    }

    /**
     * Live ratios for today: per room, children signed in now, staff signed in now (Staff Sign In / Out),
     * staff needed, and who is on the rota now but not signed in.
     */
    public static function live(Nursery $nursery): array
    {
        $timezone = $nursery->timezone ?: config('app.timezone');
        $now = Carbon::now($timezone);
        $today = $now->toDateString();
        $time = $now->format('H:i');

        $openSessions = StaffAttendanceSession::where('nursery_id', $nursery->id)
            ->whereDate('session_date', $today)
            ->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')
            ->get(['staff_user_id', 'room_id']);
        $staff = self::staff($nursery)->keyBy('id');
        $rotaNow = RotaShift::with('user:id,name')->where('nursery_id', $nursery->id)->whereDate('shift_date', $today)->get()
            ->filter(fn (RotaShift $s) => $s->covers($time));

        $rows = [];
        foreach (self::rooms($nursery) as $room) {
            $childIds = KioskStatus::signedInChildIds($nursery->id, $room->id, $timezone);
            $children = Child::whereIn('id', $childIds ?: [0])->get(['id', 'name', 'date_of_birth']);

            // A staff member counts in a room when they signed in to it, or (no room on the sign in)
            // when it is their only assigned room.
            $inRoom = $openSessions->filter(function ($session) use ($room, $staff) {
                if ($session->room_id) {
                    return (int) $session->room_id === (int) $room->id;
                }
                $member = $staff->get($session->staff_user_id);

                return $member && $member->rooms->count() === 1 && (int) $member->rooms->first()->id === (int) $room->id;
            })->pluck('staff_user_id')->unique();

            $needed = self::required($room, $children, $time, $now);
            $signedInIds = $openSessions->pluck('staff_user_id')->unique();
            $rows[] = [
                'room' => $room,
                'children' => $children->count(),
                'staff' => $inRoom->map(fn ($id) => $staff->get($id)?->name)->filter()->values()->all(),
                'staff_count' => $inRoom->count(),
                'needed' => $needed,
                'ok' => $inRoom->count() >= $needed,
                'ratio' => self::ratioText($room),
                'rota_not_signed_in' => $rotaNow->where('room_id', $room->id)
                    ->reject(fn (RotaShift $s) => $signedInIds->contains($s->user_id))
                    ->map(fn (RotaShift $s) => $s->user?->name . ' (' . $s->label() . ')')->values()->all(),
            ];
        }

        return ['time' => $now->format('g:i A'), 'date' => $today, 'rooms' => $rows];
    }
}
