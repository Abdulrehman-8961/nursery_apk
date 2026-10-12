<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ChildMenuPlan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ChildMenuPlanController extends Controller
{
    private const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    private const MEAL_TYPES = ['breakfast', 'morning_snack', 'lunch', 'afternoon_snack', 'tea'];

    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Child $child)
    {
        $nursery = $this->nursery();
        $this->authorizeChild($child, $nursery->id);

        $plans = $child->menuPlans()->latest('week_start')->latest()->get();

        return view('children.menu_plans.index', [
            'nursery' => $nursery,
            'child' => $child,
            'plans' => $plans,
            'editPlan' => null,
            'days' => self::DAYS,
            'mealTypes' => self::MEAL_TYPES,
        ]);
    }

    public function store(Request $request, Child $child)
    {
        $nursery = $this->nursery();
        $this->authorizeChild($child, $nursery->id);
        $validated = $this->validatePlan($request);

        $child->menuPlans()->create([
            'nursery_id' => $nursery->id,
            'title' => $validated['title'],
            'week_start' => $validated['week_start'] ?? null,
            'meals' => $this->normalizedMeals($validated['meals'] ?? []),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('children.menu-plans.index', $child)->with('status', 'Menu plan created.');
    }

    public function edit(ChildMenuPlan $menuPlan)
    {
        $nursery = $this->nursery();
        $this->authorizePlan($menuPlan, $nursery->id);
        $child = $menuPlan->child;

        return view('children.menu_plans.index', [
            'nursery' => $nursery,
            'child' => $child,
            'plans' => $child->menuPlans()->latest('week_start')->latest()->get(),
            'editPlan' => $menuPlan,
            'days' => self::DAYS,
            'mealTypes' => self::MEAL_TYPES,
        ]);
    }

    public function update(Request $request, ChildMenuPlan $menuPlan)
    {
        $nursery = $this->nursery();
        $this->authorizePlan($menuPlan, $nursery->id);
        $validated = $this->validatePlan($request);

        $menuPlan->update([
            'title' => $validated['title'],
            'week_start' => $validated['week_start'] ?? null,
            'meals' => $this->normalizedMeals($validated['meals'] ?? []),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('children.menu-plans.index', $menuPlan->child_id)->with('status', 'Menu plan updated.');
    }

    public function destroy(ChildMenuPlan $menuPlan)
    {
        $nursery = $this->nursery();
        $this->authorizePlan($menuPlan, $nursery->id);
        $childId = $menuPlan->child_id;
        $menuPlan->delete();

        return redirect()->route('children.menu-plans.index', $childId)->with('status', 'Menu plan removed.');
    }

    public function download(ChildMenuPlan $menuPlan)
    {
        $nursery = $this->nursery();
        $this->authorizePlan($menuPlan, $nursery->id);
        $menuPlan->load('child.room');

        $pdf = Pdf::loadView('pdf.child_menu_plan', [
            'nursery' => $nursery,
            'plan' => $menuPlan,
            'days' => self::DAYS,
            'mealTypes' => self::MEAL_TYPES,
        ])->setPaper('a4', 'landscape');

        return $pdf->download((Str::slug($menuPlan->child->name) ?: 'child') . '-menu-plan.pdf');
    }

    private function validatePlan(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'week_start' => ['nullable', 'date'],
            'meals' => ['nullable', 'array'],
            'meals.*' => ['nullable', 'array'],
            'meals.*.*' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
    }

    private function normalizedMeals(array $input): array
    {
        $meals = [];
        foreach (self::DAYS as $day) {
            foreach (self::MEAL_TYPES as $mealType) {
                $meals[$day][$mealType] = trim((string) data_get($input, $day . '.' . $mealType, ''));
            }
        }

        return $meals;
    }

    private function nursery()
    {
        $user = Auth::user();
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);

        return $nursery;
    }

    private function authorizeChild(Child $child, int $nurseryId): void
    {
        abort_unless((int) $child->nursery_id === $nurseryId, 403);
    }

    private function authorizePlan(ChildMenuPlan $plan, int $nurseryId): void
    {
        abort_unless((int) $plan->nursery_id === $nurseryId, 403);
    }
}
