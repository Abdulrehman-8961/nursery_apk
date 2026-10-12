<?php

namespace App\Http\Controllers;

use App\Models\RiskAssessmentCheck;
use App\Models\RiskAssessmentItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RiskAssessmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $date = $request->get('date') ?: now()->toDateString();
        $weekStart = Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->toDateString();

        $items = RiskAssessmentItem::where('nursery_id', $nursery->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $checks = RiskAssessmentCheck::where('nursery_id', $nursery->id)
            ->where('week_start_date', $weekStart)
            ->whereIn('risk_assessment_item_id', $items->pluck('id')->all())
            ->get()
            ->keyBy('risk_assessment_item_id');

        return view('risk_assessments.index', [
            'nursery' => $nursery,
            'items' => $items,
            'checks' => $checks,
            'selectedDate' => $date,
            'weekStart' => $weekStart,
        ]);
    }

    public function upsert(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'item_id' => ['required', 'integer', 'exists:risk_assessment_items,id'],
            'week_start_date' => ['required', 'date'],
            'day' => ['nullable', 'in:mon,tue,wed,thu,fri'],
            'checked' => ['nullable', 'boolean'],
            'action_taken' => ['nullable', 'string', 'max:5000'],
        ]);

        $item = RiskAssessmentItem::where('id', (int) $validated['item_id'])
            ->where('nursery_id', $nursery->id)
            ->first();
        if (!$item) {
            abort(403);
        }

        $weekStart = Carbon::parse($validated['week_start_date'])->startOfWeek(Carbon::MONDAY)->toDateString();

        $check = RiskAssessmentCheck::firstOrCreate(
            [
                'nursery_id' => $nursery->id,
                'risk_assessment_item_id' => $item->id,
                'week_start_date' => $weekStart,
            ],
            [
                'updated_by' => $user->id,
            ]
        );

        $updates = ['updated_by' => $user->id];
        if (!empty($validated['day'])) {
            $updates[$validated['day']] = (bool) ($validated['checked'] ?? false);
        }
        if ($request->has('action_taken')) {
            $updates['action_taken'] = $validated['action_taken'] ?? null;
        }

        $check->update($updates);

        return response()->json(['message' => 'Saved.']);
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

