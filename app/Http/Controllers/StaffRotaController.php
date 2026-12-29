<?php

namespace App\Http\Controllers;

use App\Models\Nursery;
use App\Models\RotaShift;
use App\Services\StaffRota;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Staff > Sign In / Out > Rota and Live ratios (section 8). Owners plan the rota; staff can see it
 * and the live ratios. The app uses the same service through Api\V1\StaffRotaController.
 */
class StaffRotaController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    private function nursery(): Nursery
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_unless($nursery, 404);

        return $nursery;
    }

    private function owner(): Nursery
    {
        abort_unless(Auth::user()?->role === 'nursery', 403);

        return $this->nursery();
    }

    public function index(Request $request)
    {
        $nursery = $this->nursery();
        $timezone = $nursery->timezone ?: config('app.timezone');
        $weekStart = StaffRota::weekStart($request->query('week'), $timezone);
        $weekEnd = $weekStart->copy()->addDays(6);
        $shifts = StaffRota::shifts($nursery, $weekStart, $weekEnd);
        $staff = StaffRota::staff($nursery);

        return view('staff.rota', [
            'nursery' => $nursery,
            'weekStart' => $weekStart,
            'days' => collect(CarbonPeriod::create($weekStart, $weekEnd))->map(fn ($d) => $d->copy()),
            'staff' => $staff,
            'rooms' => StaffRota::rooms($nursery),
            'shiftsByCell' => $shifts->groupBy(fn (RotaShift $s) => $s->user_id . '|' . $s->shift_date->toDateString()),
            'hoursByStaff' => $shifts->groupBy('user_id')->map(fn ($items) => $items->sum(fn (RotaShift $s) => $s->hours())),
            'cover' => StaffRota::cover($nursery, $weekStart, $shifts),
            'canManage' => Auth::user()->role === 'nursery',
            'today' => Carbon::now($timezone)->toDateString(),
        ]);
    }

    public static function validateShift(Request $request, Nursery $nursery): array
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('nursery_id', $nursery->id)->where('role', 'staff')],
            'room_id' => ['nullable', Rule::exists('rooms', 'id')->where('nursery_id', $nursery->id)],
            'shift_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'note' => ['nullable', 'string', 'max:120'],
            'repeat_days' => ['nullable', 'array'],
            'repeat_days.*' => ['date'],
        ], ['end_time.after' => __('The shift must end after it starts.')]);
        $data['break_minutes'] = (int) ($data['break_minutes'] ?? 0);

        return $data;
    }

    /** Add a shift; "repeat_days" adds the same shift on other days of the week too. */
    public function store(Request $request)
    {
        $nursery = $this->owner();
        $data = self::validateShift($request, $nursery);
        $dates = collect([$data['shift_date']])->merge($data['repeat_days'] ?? [])->map(fn ($d) => Carbon::parse($d)->toDateString())->unique();
        foreach ($dates as $date) {
            RotaShift::create(collect($data)->except('repeat_days')->all() + ['shift_date' => $date, 'nursery_id' => $nursery->id, 'created_by' => Auth::id()]);
        }

        return redirect()->route('staff.rota', ['week' => StaffRota::weekStart($data['shift_date'], 'UTC')->toDateString()])
            ->with('status', trans_choice(':count shift added.|:count shifts added.', $dates->count(), ['count' => $dates->count()]));
    }

    public function update(Request $request, RotaShift $shift)
    {
        $nursery = $this->owner();
        abort_unless((int) $shift->nursery_id === (int) $nursery->id, 404);
        $shift->update(collect(self::validateShift($request, $nursery))->except('repeat_days')->all());

        return redirect()->route('staff.rota', ['week' => StaffRota::weekStart($shift->shift_date->toDateString(), 'UTC')->toDateString()])
            ->with('status', __('Shift saved.'));
    }

    public function destroy(RotaShift $shift)
    {
        $nursery = $this->owner();
        abort_unless((int) $shift->nursery_id === (int) $nursery->id, 404);
        $week = StaffRota::weekStart($shift->shift_date->toDateString(), 'UTC')->toDateString();
        $shift->delete();

        return redirect()->route('staff.rota', ['week' => $week])->with('status', __('Shift removed.'));
    }

    public function copyWeek(Request $request)
    {
        $nursery = $this->owner();
        $weekStart = StaffRota::weekStart($request->input('week'), $nursery->timezone ?: config('app.timezone'));
        $copied = StaffRota::copyPreviousWeek($nursery, $weekStart, Auth::user());

        return redirect()->route('staff.rota', ['week' => $weekStart->toDateString()])
            ->with('status', $copied ? trans_choice(':count shift copied from last week.|:count shifts copied from last week.', $copied, ['count' => $copied]) : __('Nothing to copy: last week has no shifts, or they are already here.'));
    }

    public function ratios(Request $request)
    {
        $nursery = $this->nursery();
        $live = StaffRota::live($nursery);
        if ($request->wantsJson()) {
            return response()->json(['time' => $live['time'], 'rooms' => collect($live['rooms'])->map(fn ($r) => collect($r)->except('room')->put('room', $r['room']->name))->values()]);
        }

        return view('staff.ratios', ['live' => $live]);
    }
}
