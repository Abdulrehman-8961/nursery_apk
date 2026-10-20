<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ChildMenuPlanController;
use App\Http\Controllers\NurseryMenuController;
use App\Models\Child;
use App\Models\ChildMenuPlan;
use App\Models\NurseryMenu;
use App\Support\Api\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * The website's "Menu (Meals & Intake)": the nursery's weekly menu (Mon–Fri x 5 meals)
 * and each child's own menu plans. Writes run through the web NurseryMenuController /
 * ChildMenuPlanController so the rules stay the website's.
 */
class MealMenuController extends ApiController
{
    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    public const MEAL_TYPES = ['breakfast', 'morning_snack', 'lunch', 'afternoon_snack', 'tea'];

    /**
     * Query: week_start (any date in the week, Y-m-d; default this week).
     */
    public function show(Request $request)
    {
        $request->validate(['week_start' => ['nullable', 'date_format:Y-m-d']]);

        return ApiResponse::success($this->weekPayload($this->weekStart($request->input('week_start'))));
    }

    public function save(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'week_start' => ['required', 'date_format:Y-m-d'],
            'meals' => ['nullable', 'array'],
            'meals.*' => ['nullable', 'array'],
            'meals.*.*' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $result = $this->forwarder()->call(NurseryMenuController::class, 'save', $validated);
        if (!$result->ok()) {
            return $result->errorResponse();
        }

        return ApiResponse::success($this->weekPayload($this->weekStart($validated['week_start'])), 'Weekly menu saved.');
    }

    public function destroy(NurseryMenu $menu)
    {
        abort_unless((int) $menu->nursery_id === $this->nursery()->id, 404);
        $weekStart = $menu->week_start;
        $this->forwarder()->call(NurseryMenuController::class, 'destroy', [], [], [$menu], [], 'DELETE');

        return ApiResponse::success($this->weekPayload($weekStart), 'Weekly menu removed.');
    }

    public function childPlans(Child $child)
    {
        $this->ensureChild($child);

        return ApiResponse::success([
            'child' => ['id' => $child->id, 'name' => $child->name],
            'days' => self::DAYS,
            'meal_types' => self::MEAL_TYPES,
            'plans' => $child->menuPlans()->latest('week_start')->latest()->get()->map(fn (ChildMenuPlan $plan) => $this->planPayload($plan))->values(),
        ]);
    }

    public function storeChildPlan(Request $request, Child $child)
    {
        $this->ensureChild($child);
        $lastId = (int) ChildMenuPlan::where('child_id', $child->id)->max('id');
        $result = $this->forwarder()->call(ChildMenuPlanController::class, 'store', $this->validatePlan($request), [], [$child]);
        if (!$result->ok()) {
            return $result->errorResponse();
        }

        $plan = ChildMenuPlan::where('child_id', $child->id)->where('id', '>', $lastId)->latest('id')->firstOrFail();

        return ApiResponse::created($this->planPayload($plan), 'Menu plan created.');
    }

    public function updateChildPlan(Request $request, ChildMenuPlan $menuPlan)
    {
        $this->ensurePlan($menuPlan);
        $result = $this->forwarder()->call(ChildMenuPlanController::class, 'update', $this->validatePlan($request), [], [$menuPlan], [], 'PUT');
        if (!$result->ok()) {
            return $result->errorResponse();
        }

        return ApiResponse::success($this->planPayload($menuPlan->fresh()), 'Menu plan updated.');
    }

    public function destroyChildPlan(ChildMenuPlan $menuPlan)
    {
        $this->ensurePlan($menuPlan);
        $this->forwarder()->call(ChildMenuPlanController::class, 'destroy', [], [], [$menuPlan], [], 'DELETE');

        return ApiResponse::success(null, 'Menu plan removed.');
    }

    private function weekPayload(Carbon $weekStart): array
    {
        $nurseryId = $this->nursery()->id;
        $menu = NurseryMenu::with('days')
            ->where('nursery_id', $nurseryId)
            ->whereDate('week_start', $weekStart->toDateString())
            ->first();
        $days = $menu?->days?->keyBy('day') ?? collect();

        return [
            'week_start' => $weekStart->toDateString(),
            'days' => self::DAYS,
            'meal_types' => self::MEAL_TYPES,
            'menu' => $menu ? [
                'id' => $menu->id,
                'title' => $menu->title,
                'notes' => $menu->notes,
                'meals' => collect(self::DAYS)->mapWithKeys(fn ($day) => [
                    $day => collect(self::MEAL_TYPES)->mapWithKeys(fn ($meal) => [$meal => $days->get($day)?->{$meal} ?: null])->all(),
                ])->all(),
            ] : null,
            'saved_weeks' => NurseryMenu::where('nursery_id', $nurseryId)
                ->orderByDesc('week_start')
                ->orderByDesc('id')
                ->get(['id', 'title', 'week_start'])
                ->map(fn (NurseryMenu $saved) => ['id' => $saved->id, 'title' => $saved->title, 'week_start' => optional($saved->week_start)->toDateString()])
                ->values(),
        ];
    }

    private function planPayload(ChildMenuPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'child_id' => $plan->child_id,
            'title' => $plan->title,
            'week_start' => optional($plan->week_start)->toDateString(),
            'notes' => $plan->notes,
            'meals' => collect(self::DAYS)->mapWithKeys(fn ($day) => [
                $day => collect(self::MEAL_TYPES)->mapWithKeys(fn ($meal) => [$meal => data_get($plan->meals, "{$day}.{$meal}") ?: null])->all(),
            ])->all(),
            'updated_at' => optional($plan->updated_at)->toIso8601String(),
        ];
    }

    private function validatePlan(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'week_start' => ['nullable', 'date_format:Y-m-d'],
            'meals' => ['nullable', 'array'],
            'meals.*' => ['nullable', 'array'],
            'meals.*.*' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
    }

    private function weekStart(?string $date): Carbon
    {
        $timezone = $this->nursery()->timezone ?? config('app.timezone');

        return Carbon::parse($date ?: Carbon::now($timezone)->toDateString(), $timezone)->startOfWeek(Carbon::MONDAY);
    }

    private function ensureChild(Child $child): void
    {
        abort_unless((int) $child->nursery_id === $this->nursery()->id, 404);
    }

    private function ensurePlan(ChildMenuPlan $plan): void
    {
        abort_unless((int) $plan->nursery_id === $this->nursery()->id, 404);
    }
}
