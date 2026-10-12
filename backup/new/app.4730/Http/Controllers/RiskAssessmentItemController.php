<?php

namespace App\Http\Controllers;

use App\Models\RiskAssessmentItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RiskAssessmentItemController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();
        $nursery = $this->resolveNurseryAdmin($user);

        $items = RiskAssessmentItem::where('nursery_id', $nursery->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('risk_assessment_items.index', compact('items'));
    }

    public function create()
    {
        $user = Auth::user();
        $this->resolveNurseryAdmin($user);

        return view('risk_assessment_items.create');
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNurseryAdmin($user);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $max = (int) RiskAssessmentItem::where('nursery_id', $nursery->id)
            ->max('sort_order');

        RiskAssessmentItem::create([
            'nursery_id' => $nursery->id,
            'title' => trim($validated['title']),
            // Area is not exposed in UI for now.
            'area' => 'indoor',
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $max + 1,
        ]);

        return redirect()->route('risk-assessment-items.index')->with('status', 'Item added.');
    }

    public function edit(RiskAssessmentItem $risk_assessment_item)
    {
        $user = Auth::user();
        $nursery = $this->resolveNurseryAdmin($user);
        $this->authorizeItem($risk_assessment_item, $nursery->id);

        return view('risk_assessment_items.edit', ['item' => $risk_assessment_item]);
    }

    public function update(Request $request, RiskAssessmentItem $risk_assessment_item)
    {
        $user = Auth::user();
        $nursery = $this->resolveNurseryAdmin($user);
        $this->authorizeItem($risk_assessment_item, $nursery->id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $risk_assessment_item->update([
            'title' => trim($validated['title']),
            // Area is not exposed in UI for now.
            'area' => $risk_assessment_item->area ?: 'indoor',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('risk-assessment-items.index')->with('status', 'Saved.');
    }

    public function destroy(RiskAssessmentItem $risk_assessment_item)
    {
        $user = Auth::user();
        $nursery = $this->resolveNurseryAdmin($user);
        $this->authorizeItem($risk_assessment_item, $nursery->id);

        $risk_assessment_item->delete();

        return redirect()->route('risk-assessment-items.index')->with('status', 'Deleted.');
    }

    private function authorizeItem(RiskAssessmentItem $item, int $nurseryId): void
    {
        if ((int) $item->nursery_id !== (int) $nurseryId) {
            abort(403);
        }
    }

    private function resolveNurseryAdmin($user)
    {
        if (!$user || ($user->role ?? null) !== 'nursery') {
            abort(403);
        }

        $nursery = $user->ownedNursery ?? $user->nursery;
        if (!$nursery) {
            abort(403);
        }

        if ($nursery && !$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        return $nursery;
    }
}
