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
    public function categories(Request $request)
    {
        $request->validate(['weekly_plan_id' => ['required', 'integer']]);
        $plan = \App\Models\WeeklyPlan::where('nursery_id', $this->nursery()->id)->findOrFail($request->integer('weekly_plan_id'));
        return ApiResponse::list(\App\Models\WeeklyPlanCategory::where('weekly_plan_id', $plan->id)->orderBy('sort_order')->orderBy('id')->get(['id', 'title', 'is_active']));
    }

    public function saveCategory(Request $request, ?\App\Models\WeeklyPlanCategory $category = null)
    {
        if ($category) abort_unless((int) $category->nursery_id === $this->nursery()->id, 404);
        $method = $request->isMethod('delete') ? 'destroy' : ($category ? 'update' : 'store');
        $this->forwarder()->call(\App\Http\Controllers\WeeklyPlanCategoryController::class, $method, $request->except('_method'), [], array_filter([$category]), [], $request->method());
        return ApiResponse::success(null, 'Category saved.');
    }

    public function reorderCategories(Request $request)
    {
        $this->forwarder()->call(\App\Http\Controllers\WeeklyPlanCategoryController::class, 'reorder', $request->all());
        return ApiResponse::success(null, 'Categories reordered.');
    }

    public function shareWeekly(\App\Models\WeeklyPlan $plan)
    {
        abort_unless((int) $plan->nursery_id === $this->nursery()->id, 404);
        $this->forwarder()->call(WeeklyPlanController::class, 'ensureShareLink', [], [], [$plan]);
        return ApiResponse::success(['url' => route('weekly-plans.share', ['token' => $plan->fresh()->share_token])]);
    }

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

        $web = $this->forwarder()->viewData(WeeklyPlanController::class, 'index', ['date' => $request->query('week_start', now()->toDateString())]);
        $data = $this->mobileData($this->mobile()->weeklyPlan($request));
        $data['categories'] = $web['categories']->map(fn ($category) => $category->only(['id', 'title', 'sort_order']))->values();
        $data['learning_area_options'] = array_combine($web['learningAreas'], $web['learningAreas']);
        $data['activity_options'] = $web['activityOptions'] + ['custom' => 'Custom activity'];
        $data['staff_options'] = $web['staff']->map(fn ($staff) => ['id' => $staff->id, 'name' => $staff->name])->values();
        return ApiResponse::success($data);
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
