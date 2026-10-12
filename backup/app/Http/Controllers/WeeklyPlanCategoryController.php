<?php

namespace App\Http\Controllers;

use App\Models\WeeklyPlanCategory;
use App\Models\WeeklyPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class WeeklyPlanCategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'weekly_plan_id' => ['required', 'integer', 'exists:weekly_plans,id'],
            'title' => ['required', 'string', 'max:160'],
        ]);

        $plan = WeeklyPlan::where('id', (int) $validated['weekly_plan_id'])
            ->where('nursery_id', $nursery->id)
            ->firstOrFail();

        $title = trim((string) $validated['title']);
        if ($title === '') {
            return back()->withErrors(['title' => 'Title is required.'])->withInput();
        }

        $nextSort = (int) (WeeklyPlanCategory::where('weekly_plan_id', $plan->id)->max('sort_order') ?? 0) + 1;

        WeeklyPlanCategory::create([
            'nursery_id' => $nursery->id,
            'weekly_plan_id' => $plan->id,
            'title' => $title,
            'sort_order' => $nextSort,
            'is_active' => true,
        ]);

        return back()->with('status', 'Category added.');
    }

    public function update(Request $request, WeeklyPlanCategory $category)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ((int) $category->nursery_id !== (int) $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:160',
                Rule::unique('weekly_plan_categories', 'title')
                    ->where(fn ($q) => $q->where('weekly_plan_id', $category->weekly_plan_id))
                    ->ignore($category->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'title' => trim((string) $validated['title']),
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return back()->with('status', 'Category updated.');
    }

    public function destroy(Request $request, WeeklyPlanCategory $category)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ((int) $category->nursery_id !== (int) $nursery->id) {
            abort(403);
        }

        $category->delete();

        return back()->with('status', 'Category deleted.');
    }

    public function reorder(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'weekly_plan_id' => ['required', 'integer', 'exists:weekly_plans,id'],
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer'],
            'orders' => ['nullable', 'array'],
        ]);

        $plan = WeeklyPlan::where('id', (int) $validated['weekly_plan_id'])
            ->where('nursery_id', $nursery->id)
            ->firstOrFail();

        $ids = array_values(array_unique(array_map('intval', $validated['ids'] ?? [])));

        if (!empty($ids)) {
            $allowed = WeeklyPlanCategory::where('weekly_plan_id', $plan->id)
                ->whereIn('id', $ids)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $allowedSet = array_flip($allowed);
            $ordered = array_values(array_filter($ids, fn ($id) => isset($allowedSet[$id])));

            $sort = 0;
            foreach ($ordered as $id) {
                WeeklyPlanCategory::where('weekly_plan_id', $plan->id)->where('id', $id)->update(['sort_order' => $sort]);
                $sort++;
            }

            if ($request->expectsJson()) {
                return response()->json(['ok' => true]);
            }

            return back()->with('status', 'Categories reordered.');
        }

        /** @var array<string, mixed> $ordersRaw */
        $ordersRaw = $validated['orders'] ?? [];

        $pairs = [];
        foreach ($ordersRaw as $id => $order) {
            $id = (int) $id;
            $order = (int) $order;
            if ($id <= 0) {
                continue;
            }
            $pairs[$id] = $order;
        }

        if (empty($pairs)) {
            return $request->expectsJson() ? response()->json(['ok' => true]) : back();
        }

        $ids = array_keys($pairs);
        $existing = WeeklyPlanCategory::where('weekly_plan_id', $plan->id)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $filteredPairs = array_intersect_key($pairs, array_flip($existing));
        asort($filteredPairs, SORT_NUMERIC);

        $sort = 0;
        foreach (array_keys($filteredPairs) as $id) {
            WeeklyPlanCategory::where('weekly_plan_id', $plan->id)->where('id', $id)->update(['sort_order' => $sort]);
            $sort++;
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Categories reordered.');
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
