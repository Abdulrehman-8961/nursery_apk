<?php

namespace App\Http\Controllers;

use App\Models\DailySchedule;
use App\Models\DailyScheduleSlot;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyScheduleController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $date = $request->get('date') ?: now()->toDateString();
        $date = Carbon::parse($date)->toDateString();

        $schedule = DailySchedule::firstOrCreate([
            'nursery_id' => $nursery->id,
            'schedule_date' => $date,
        ]);

        $slots = $schedule->slots()->with(['staff:id,name,email'])->get();

        $staff = User::query()
            ->where(function ($q) use ($nursery) {
                $q->where(function ($inner) use ($nursery) {
                    $inner->where('nursery_id', $nursery->id)
                        ->whereIn('role', ['nursery', 'staff']);
                })->orWhere(function ($inner) use ($nursery) {
                    // Some staff accounts may be linked via room assignments but have nursery_id unset.
                    $inner->where('role', 'staff')
                        ->whereExists(function ($exists) use ($nursery) {
                            $exists->selectRaw('1')
                                ->from('room_user')
                                ->join('rooms', 'rooms.id', '=', 'room_user.room_id')
                                ->whereColumn('room_user.user_id', 'users.id')
                                ->where('rooms.nursery_id', $nursery->id);
                        });
                });
            })
            ->orderByRaw("FIELD(role, 'nursery', 'staff') ASC")
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return view('schedules.index', compact('nursery', 'schedule', 'slots', 'staff', 'date'));
    }

    public function storeSlot(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'schedule_id' => ['required', 'integer', 'exists:daily_schedules,id'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'title' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $schedule = DailySchedule::where('id', (int) $validated['schedule_id'])
            ->where('nursery_id', $nursery->id)
            ->firstOrFail();

        $sortOrder = (int) (DailyScheduleSlot::where('daily_schedule_id', $schedule->id)->max('sort_order') ?? 0) + 1;

        $slot = DailyScheduleSlot::create([
            'nursery_id' => $nursery->id,
            'daily_schedule_id' => $schedule->id,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
            'sort_order' => $sortOrder,
        ]);

        $staffIds = $this->filterStaffIds($nursery->id, $validated['staff_ids'] ?? []);
        $slot->staff()->sync($staffIds);

        return redirect()->route('schedules.index', ['date' => $schedule->schedule_date->toDateString()])
            ->with('status', 'Schedule slot added.');
    }

    public function updateSlot(Request $request, DailyScheduleSlot $slot)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($slot->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'title' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $slot->update([
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $staffIds = $this->filterStaffIds($nursery->id, $validated['staff_ids'] ?? []);
        $slot->staff()->sync($staffIds);

        $date = optional($slot->schedule)->schedule_date?->toDateString() ?? now()->toDateString();
        return redirect()->route('schedules.index', ['date' => $date])->with('status', 'Schedule slot updated.');
    }

    public function destroySlot(DailyScheduleSlot $slot)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($slot->nursery_id !== $nursery->id) {
            abort(403);
        }

        $date = optional($slot->schedule)->schedule_date?->toDateString() ?? now()->toDateString();
        $slot->delete();

        return redirect()->route('schedules.index', ['date' => $date])->with('status', 'Schedule slot deleted.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $date = $request->get('date') ?: now()->toDateString();
        $date = Carbon::parse($date)->toDateString();

        $schedule = DailySchedule::where('nursery_id', $nursery->id)->where('schedule_date', $date)->first();
        $slots = $schedule ? $schedule->slots()->with(['staff:id,name'])->get() : collect();

        $filename = 'schedule-' . $date . '.csv';

        return response()->streamDownload(function () use ($slots) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Start', 'End', 'Title', 'Responsible staff', 'Notes']);
            foreach ($slots as $slot) {
                $staffNames = $slot->staff->pluck('name')->implode(', ');
                fputcsv($out, [$slot->start_time, $slot->end_time, $slot->title, $staffNames, $slot->notes]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $date = $request->get('date') ?: now()->toDateString();
        $date = Carbon::parse($date)->toDateString();

        $schedule = DailySchedule::firstOrCreate([
            'nursery_id' => $nursery->id,
            'schedule_date' => $date,
        ]);

        $slots = $schedule->slots()->with(['staff:id,name'])->get();

        $pdf = Pdf::loadView('pdf.daily_schedule', [
            'nursery' => $nursery,
            'schedule' => $schedule,
            'slots' => $slots,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('schedule-' . $date . '.pdf');
    }

    public function ensureShareLink(Request $request, DailySchedule $schedule)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($schedule->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (!$schedule->share_token) {
            $schedule->share_token = Str::random(48);
            $schedule->save();
        }

        return redirect()->route('schedules.index', ['date' => $schedule->schedule_date->toDateString()])
            ->with('share_url', route('schedules.share', ['token' => $schedule->share_token]));
    }

    public function share(string $token)
    {
        $schedule = DailySchedule::where('share_token', $token)->firstOrFail();
        $nursery = $schedule->nursery;
        $slots = $schedule->slots()->with(['staff:id,name'])->get();

        return view('schedules.share', [
            'nursery' => $nursery,
            'schedule' => $schedule,
            'slots' => $slots,
        ]);
    }

    private function filterStaffIds(int $nurseryId, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        return User::query()
            ->whereIn('id', $ids)
            ->where(function ($q) use ($nurseryId) {
                $q->where(function ($inner) use ($nurseryId) {
                    $inner->where('nursery_id', $nurseryId)
                        ->whereIn('role', ['nursery', 'staff']);
                })->orWhere(function ($inner) use ($nurseryId) {
                    $inner->where('role', 'staff')
                        ->whereExists(function ($exists) use ($nurseryId) {
                            $exists->selectRaw('1')
                                ->from('room_user')
                                ->join('rooms', 'rooms.id', '=', 'room_user.room_id')
                                ->whereColumn('room_user.user_id', 'users.id')
                                ->where('rooms.nursery_id', $nurseryId);
                        });
                });
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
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
}
