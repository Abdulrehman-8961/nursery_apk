<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\StaffRotaController as WebStaffRotaController;
use App\Models\RotaShift;
use App\Services\StaffRota;
use App\Support\Api\ApiResponse;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

/** The app's Staff > Rota and Live ratios: the same as the website's StaffRotaController. */
class StaffRotaController extends ApiController
{
    private function ownerOnly(Request $request): void
    {
        abort_unless($request->user()->role === 'nursery', 403, 'Only the nursery owner can change the rota.');
    }

    public static function shiftPayload(RotaShift $shift): array
    {
        return [
            'id' => $shift->id,
            'user_id' => $shift->user_id,
            'staff' => $shift->user?->name,
            'room_id' => $shift->room_id,
            'room' => $shift->room?->name,
            'date' => $shift->shift_date->toDateString(),
            'start_time' => substr((string) $shift->start_time, 0, 5),
            'end_time' => substr((string) $shift->end_time, 0, 5),
            'break_minutes' => $shift->break_minutes,
            'note' => $shift->note,
            'hours' => $shift->hours(),
        ];
    }

    public function index(Request $request)
    {
        $nursery = $this->nursery();
        $timezone = $nursery->timezone ?: config('app.timezone');
        $weekStart = StaffRota::weekStart($request->query('week'), $timezone);
        $weekEnd = $weekStart->copy()->addDays(6);
        $shifts = StaffRota::shifts($nursery, $weekStart, $weekEnd);

        return ApiResponse::success([
            'week_start' => $weekStart->toDateString(),
            'today' => Carbon::now($timezone)->toDateString(),
            'days' => collect(CarbonPeriod::create($weekStart, $weekEnd))->map(fn ($d) => ['date' => $d->toDateString(), 'label' => $d->format('D d/m')])->values(),
            'staff' => StaffRota::staff($nursery)->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values(),
            'rooms' => StaffRota::rooms($nursery)->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
            'shifts' => $shifts->map(fn (RotaShift $s) => self::shiftPayload($s))->values(),
            'hours_by_staff' => $shifts->groupBy('user_id')->map(fn ($items) => round($items->sum(fn (RotaShift $s) => $s->hours()), 2)),
            'cover' => collect(StaffRota::cover($nursery, $weekStart, $shifts))->map(fn ($row) => ['room' => $row['room']->name, 'room_id' => $row['room']->id, 'days' => $row['days']])->values(),
            'can_manage' => $request->user()->role === 'nursery',
        ]);
    }

    public function store(Request $request)
    {
        $this->ownerOnly($request);
        $nursery = $this->nursery();
        $data = WebStaffRotaController::validateShift($request, $nursery);
        $dates = collect([$data['shift_date']])->merge($data['repeat_days'] ?? [])->map(fn ($d) => Carbon::parse($d)->toDateString())->unique();
        $created = $dates->map(fn ($date) => RotaShift::create(collect($data)->except('repeat_days')->all() + ['shift_date' => $date, 'nursery_id' => $nursery->id, 'created_by' => $request->user()->id]));

        return ApiResponse::success($created->map(fn ($s) => self::shiftPayload($s->load('user', 'room')))->values(), $created->count() . ' shift(s) added.');
    }

    public function update(Request $request, RotaShift $shift)
    {
        $this->ownerOnly($request);
        $nursery = $this->nursery();
        abort_unless((int) $shift->nursery_id === (int) $nursery->id, 404);
        $shift->update(collect(WebStaffRotaController::validateShift($request, $nursery))->except('repeat_days')->all());

        return ApiResponse::success(self::shiftPayload($shift->fresh()->load('user', 'room')), 'Shift saved.');
    }

    public function destroy(Request $request, RotaShift $shift)
    {
        $this->ownerOnly($request);
        abort_unless((int) $shift->nursery_id === (int) $this->nursery()->id, 404);
        $shift->delete();

        return ApiResponse::success(null, 'Shift removed.');
    }

    public function copyWeek(Request $request)
    {
        $this->ownerOnly($request);
        $nursery = $this->nursery();
        $weekStart = StaffRota::weekStart($request->input('week'), $nursery->timezone ?: config('app.timezone'));
        $copied = StaffRota::copyPreviousWeek($nursery, $weekStart, $request->user());

        return ApiResponse::success(['copied' => $copied], $copied ? $copied . ' shift(s) copied from last week.' : 'Nothing to copy: last week has no shifts, or they are already here.');
    }

    public function ratios()
    {
        $live = StaffRota::live($this->nursery());

        return ApiResponse::success([
            'time' => $live['time'],
            'date' => $live['date'],
            'rooms' => collect($live['rooms'])->map(fn ($r) => collect($r)->except('room')->merge(['room' => $r['room']->name, 'room_id' => $r['room']->id])->all())->values(),
        ]);
    }
}
