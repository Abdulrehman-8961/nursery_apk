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
        $date = Carbon::parse($request->get('date') ?: now()->toDateString())->toDateString();

        $schedule = DailySchedule::firstOrCreate([
            'nursery_id' => $nursery->id,
            'schedule_date' => $date,
        ]);

        $schedule->load(['slots.staff:id,name,email,role']);
        $staff = $this->staffForNursery($nursery->id)->get(['id', 'name', 'email', 'role']);

        return view('schedules.index', compact('nursery', 'schedule', 'staff', 'date'));
    }

    public function storeSlot(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'title' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer'],
        ]);

        $date = Carbon::parse($validated['date'])->toDateString();
        $schedule = DailySchedule::firstOrCreate([
            'nursery_id' => $nursery->id,
            'schedule_date' => $date,
        ]);

        $slot = DailyScheduleSlot::create([
            'nursery_id' => $nursery->id,
            'daily_schedule_id' => $schedule->id,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
            'sort_order' => DailyScheduleSlot::where('daily_schedule_id', $schedule->id)->max('sort_order') + 1,
        ]);

        $slot->staff()->sync($this->filterStaffIds($nursery->id, $validated['staff_ids'] ?? []));

        return redirect()->route('schedules.index', ['date' => $date])->with('status', 'Schedule slot added.');
    }

    public function updateSlot(Request $request, DailyScheduleSlot $slot)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ((int) $slot->nursery_id !== (int) $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'title' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer'],
        ]);

        $slot->update([
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
            'sort_order' => $validated['sort_order'] ?? $slot->sort_order,
        ]);

        $slot->staff()->sync($this->filterStaffIds($nursery->id, $validated['staff_ids'] ?? []));

        $date = optional($slot->schedule)->schedule_date?->toDateString() ?? now()->toDateString();

        return redirect()->route('schedules.index', ['date' => $date])->with('status', 'Schedule slot updated.');
    }

    public function destroySlot(DailyScheduleSlot $slot)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ((int) $slot->nursery_id !== (int) $nursery->id) {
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
        $date = Carbon::parse($request->get('date') ?: now()->toDateString())->toDateString();
        $schedule = DailySchedule::where('nursery_id', $nursery->id)
            ->where('schedule_date', $date)
            ->with(['slots.staff:id,name'])
            ->first();

        return response()->streamDownload(function () use ($date, $schedule) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Start', 'End', 'Title', 'Notes', 'Staff']);

            foreach ($schedule?->slots ?? [] as $slot) {
                fputcsv($out, [
                    $date,
                    substr((string) $slot->start_time, 0, 5),
                    substr((string) $slot->end_time, 0, 5),
                    $slot->title,
                    $slot->notes ?? '',
                    $slot->staff->pluck('name')->join(', '),
                ]);
            }

            fclose($out);
        }, 'daily-schedule-' . $date . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $date = Carbon::parse($request->get('date') ?: now()->toDateString())->toDateString();
        $schedule = DailySchedule::firstOrCreate([
            'nursery_id' => $nursery->id,
            'schedule_date' => $date,
        ]);

        $schedule->load(['slots.staff:id,name']);

        $pdf = Pdf::loadView('pdf.daily_schedule', compact('nursery', 'schedule', 'date'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('daily-schedule-' . $date . '.pdf');
    }

    public function ensureShareLink(Request $request, DailySchedule $schedule)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ((int) $schedule->nursery_id !== (int) $nursery->id) {
            abort(403);
        }

        if (!$schedule->share_token) {
            $schedule->share_token = Str::random(48);
            $schedule->save();
        }

        return redirect()
            ->route('schedules.index', ['date' => $schedule->schedule_date->toDateString()])
            ->with('share_url', route('schedules.share', ['token' => $schedule->share_token]));
    }

    public function share(string $token)
    {
        $schedule = DailySchedule::where('share_token', $token)->with(['slots.staff:id,name'])->firstOrFail();
        $nursery = $schedule->nursery;
        $date = $schedule->schedule_date->toDateString();

        return view('schedules.share', compact('nursery', 'schedule', 'date'));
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

    private function staffForNursery(int $nurseryId)
    {
        return User::query()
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
            ->orderByRaw("FIELD(role, 'nursery', 'staff') ASC")
            ->orderBy('name');
    }

    private function filterStaffIds(int $nurseryId, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        return $this->staffForNursery($nurseryId)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
