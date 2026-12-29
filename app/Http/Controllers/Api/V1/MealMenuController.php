<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ChildMenuPlanController;
use App\Http\Controllers\NurseryMenuController;
use App\Models\Child;
use App\Models\ChildMenuPlan;
use App\Models\NurseryMenu;
use App\Models\NurseryMenuTemplate;
use App\Support\Api\ApiResponse;
use App\Support\MenuLayout;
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

    /** The website's "Print menu" button: the week's menu grid as a PDF. */
    public function pdf(Request $request)
    {
        $request->validate(['week_start' => ['nullable', 'date_format:Y-m-d']]);
        $weekStart = $this->weekStart($request->input('week_start'));
        $menu = $this->menuFor($weekStart);
        $grid = MenuLayout::forMenu($menu);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.meal_menu', [
            'nursery' => $this->nursery(),
            'title' => strtoupper($menu?->title ?? 'Weekly Menu'),
            'meta' => 'Week starting ' . $weekStart->format('d/m/Y'),
            'layout' => $grid['layout'],
            'cells' => $grid['cells'],
            'notes' => $menu?->notes,
        ])->setPaper('a4', 'landscape')->download('weekly-menu-' . $weekStart->toDateString() . '.pdf');
    }

    /**
     * Body: title, week_start, notes, meals[day][meal_type]. A week with custom columns also
     * sends layout {days, meals: [column names]} and meals[day][column index].
     */
    public function save(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'week_start' => ['required', 'date_format:Y-m-d'],
            'meals' => ['nullable', 'array'],
            'meals.*' => ['nullable', 'array'],
            'meals.*.*' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'layout' => ['nullable', 'array'],
            'layout.days' => ['required_with:layout', 'array', 'min:1'],
            'layout.days.*' => ['string', 'in:' . implode(',', MenuLayout::WEEK_DAYS)],
            'layout.meals' => ['required_with:layout', 'array', 'min:1', 'max:' . MenuLayout::MAX_MEALS],
            'layout.meals.*' => ['nullable', 'string', 'max:60'],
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

    // ---------- Menu templates (Weekly Menu > Menu templates folder) ----------

    public function templates()
    {
        return ApiResponse::success([
            'week_days' => MenuLayout::WEEK_DAYS,
            'max_meals' => MenuLayout::MAX_MEALS,
            'standard_layout' => MenuLayout::standard(),
            'templates' => $this->templateQuery()->orderBy('name')->get()->map(fn (NurseryMenuTemplate $t) => $this->templatePayload($t))->values(),
        ]);
    }

    /** Body: name, layout {days, meals: [column names]}, meals[day][column index], notes. */
    public function storeTemplate(Request $request)
    {
        $template = new NurseryMenuTemplate(['nursery_id' => $this->nursery()->id]);
        $this->fillTemplate($template, $request);

        return ApiResponse::created($this->templatePayload($template), 'Menu template saved.');
    }

    public function updateTemplate(Request $request, NurseryMenuTemplate $template)
    {
        $this->ensureTemplate($template);
        $this->fillTemplate($template, $request);

        return ApiResponse::success($this->templatePayload($template->fresh()), 'Menu template updated.');
    }

    public function destroyTemplate(NurseryMenuTemplate $template)
    {
        $this->ensureTemplate($template);
        $template->delete();

        return ApiResponse::success(null, 'Menu template removed.');
    }

    /** "Use for this week". Body: week_start. Returns that week's menu. */
    public function applyTemplate(Request $request, NurseryMenuTemplate $template)
    {
        $this->ensureTemplate($template);
        $validated = $request->validate(['week_start' => ['required', 'date_format:Y-m-d']]);
        $weekStart = $this->weekStart($validated['week_start']);
        MenuLayout::applyTemplate($template, $weekStart->toDateString());

        return ApiResponse::success($this->weekPayload($weekStart), 'Template used for this week.');
    }

    public function templatePdf(NurseryMenuTemplate $template)
    {
        $this->ensureTemplate($template);
        $grid = MenuLayout::forTemplate($template);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.meal_menu', [
            'nursery' => $this->nursery(),
            'title' => strtoupper($template->name),
            'meta' => 'Menu template',
            'layout' => $grid['layout'],
            'cells' => $grid['cells'],
            'notes' => $template->notes,
        ])->setPaper('a4', 'landscape')->download((\Illuminate\Support\Str::slug($template->name) ?: 'menu-template') . '.pdf');
    }

    private function fillTemplate(NurseryMenuTemplate $template, Request $request): void
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:255']] + MenuLayout::rules());
        $grid = MenuLayout::fromInput($validated['layout'], $validated['meals'] ?? []);
        $template->fill([
            'name' => $validated['name'],
            'layout' => $grid['layout'],
            'meals' => $grid['cells'],
            'notes' => $validated['notes'] ?? null,
        ])->save();
    }

    private function templatePayload(NurseryMenuTemplate $template): array
    {
        $grid = MenuLayout::forTemplate($template);

        return [
            'id' => $template->id,
            'name' => $template->name,
            'layout' => $grid['layout'],
            'meals' => $grid['cells'],
            'notes' => $template->notes,
            'updated_at' => optional($template->updated_at)->toIso8601String(),
        ];
    }

    private function templateQuery()
    {
        return NurseryMenuTemplate::where('nursery_id', $this->nursery()->id);
    }

    private function ensureTemplate(NurseryMenuTemplate $template): void
    {
        abort_unless((int) $template->nursery_id === $this->nursery()->id, 404);
    }

    private function menuFor(Carbon $weekStart): ?NurseryMenu
    {
        return NurseryMenu::with('days')
            ->where('nursery_id', $this->nursery()->id)
            ->whereDate('week_start', $weekStart->toDateString())
            ->first();
    }

    /**
     * days / meal_types / meal_labels describe the week's grid. A standard week keeps the
     * breakfast...tea keys (older app versions); a custom week uses column indexes "0", "1"...
     */
    private function weekPayload(Carbon $weekStart): array
    {
        $nurseryId = $this->nursery()->id;
        $menu = $this->menuFor($weekStart);
        $grid = MenuLayout::forMenu($menu);
        $custom = !MenuLayout::isStandard($grid['layout']);
        $keys = $custom ? array_map('strval', array_keys($grid['layout']['meals'])) : self::MEAL_TYPES;

        return [
            'week_start' => $weekStart->toDateString(),
            'days' => $grid['layout']['days'],
            'meal_types' => $keys,
            'meal_labels' => $grid['layout']['meals'],
            'custom_layout' => $custom,
            'menu' => $menu ? [
                'id' => $menu->id,
                'title' => $menu->title,
                'notes' => $menu->notes,
                'meals' => collect($grid['layout']['days'])->mapWithKeys(fn ($day) => [
                    $day => collect($keys)->mapWithKeys(fn ($key, $index) => [$key => ($grid['cells'][$day][$index] ?? '') ?: null])->all(),
                ])->all(),
            ] : null,
            'templates' => $this->templateQuery()->orderBy('name')->get(['id', 'name'])->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values(),
            'saved_weeks' => NurseryMenu::where('nursery_id', $nurseryId)
                ->orderByDesc('week_start')
                ->orderByDesc('id')
                ->get(['id', 'title', 'week_start', 'updated_at'])
                ->map(fn (NurseryMenu $saved) => ['id' => $saved->id, 'title' => $saved->title, 'week_start' => optional($saved->week_start)->toDateString(), 'updated_at' => optional($saved->updated_at)->toIso8601String()])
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
