<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\DailyScheduleController;
use App\Http\Controllers\WeeklyPlanController;
use App\Http\Requests\Api\V1\ScheduleSlotRequest;
use App\Http\Requests\Api\V1\WeeklyPlanSaveRequest;
use App\Models\DailySchedule;
use App\Models\DailyScheduleSlot;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

/**
 * Daily schedule + weekly plan. Reads reuse Api\MobileController; writes run through the
 * web DailyScheduleController / WeeklyPlanController.
 */
class ScheduleController extends ApiController
{
    public function daily(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        return ApiResponse::success($this->mobileData($this->mobile()->dailySchedule($request)));
    }

    public function storeSlot(ScheduleSlotRequest $request)
    {
        $validated = $request->validated();
        $this->forwarder()->call(DailyScheduleController::class, 'storeSlot', $validated);

        return ApiResponse::created($this->schedule($request, $validated['date']), 'Schedule slot added.');
    }

    public function updateSlot(ScheduleSlotRequest $request, DailyScheduleSlot $slot)
    {
        abort_unless((int) $slot->nursery_id === $this->nursery()->id, 404);
        $this->forwarder()->call(DailyScheduleController::class, 'updateSlot', $request->validated(), [], [$slot]);

        return ApiResponse::success($this->schedule($request, $slot->schedule?->schedule_date?->toDateString()), 'Schedule slot updated.');
    }

    public function destroySlot(Request $request, DailyScheduleSlot $slot)
    {
        abort_unless((int) $slot->nursery_id === $this->nursery()->id, 404);
        $date = $slot->schedule?->schedule_date?->toDateString();
        $this->forwarder()->call(DailyScheduleController::class, 'destroySlot', [], [], [$slot], [], 'DELETE');

        return ApiResponse::success($this->schedule($request, $date), 'Schedule slot deleted.');
    }

    /**
     * Query: week_start (any date in the week, Y-m-d).
     */
    public function weekly(Request $request)
    {
        $request->validate(['week_start' => ['nullable', 'date_format:Y-m-d']]);

        return ApiResponse::success($this->mobileData($this->mobile()->weeklyPlan($request)));
    }

    public function saveWeekly(WeeklyPlanSaveRequest $request)
    {
        $result = $this->forwarder()->call(WeeklyPlanController::class, 'save', $request->validated());
        if (!$result->ok()) {
            return $result->errorResponse();
        }

        $request->query->set('week_start', $result->data['week_start_date'] ?? null);

        return ApiResponse::success($this->mobileData($this->mobile()->weeklyPlan($request)), 'Weekly plan saved.');
    }

    /**
     * The website's public, read-only link to one day's schedule (for parents / staff).
     * Body: date (Y-m-d). The day needs at least one saved slot.
     */
    public function share(Request $request)
    {
        $validated = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $schedule = DailySchedule::where('nursery_id', $this->nursery()->id)
            ->whereDate('schedule_date', $validated['date'])
            ->first();
        abort_unless($schedule, 422, 'Add at least one slot to this day before sharing it.');

        $this->forwarder()->call(DailyScheduleController::class, 'ensureShareLink', [], [], [$schedule]);

        return ApiResponse::success(['url' => route('schedules.share', ['token' => $schedule->fresh()->share_token])], 'Share link ready.');
    }

    private function schedule(Request $request, ?string $date): array
    {
        $request->query->set('date', $date);

        return $this->mobileData($this->mobile()->dailySchedule($request));
    }
}
