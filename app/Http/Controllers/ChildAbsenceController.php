<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ChildAbsence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Dashboard "Mark remaining children absent" with a reason (section 5). */
class ChildAbsenceController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_unless($nursery, 404);

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'reason' => ['required', Rule::in(array_keys(ChildAbsence::REASONS))],
            'note' => ['nullable', 'string', 'max:500'],
            'child_ids' => ['required', 'array', 'min:1'],
            'child_ids.*' => ['integer'],
        ]);

        $childIds = Child::where('nursery_id', $nursery->id)->whereIn('id', $validated['child_ids'])->pluck('id');
        foreach ($childIds as $childId) {
            ChildAbsence::updateOrCreate(
                ['child_id' => $childId, 'absence_date' => $validated['date']],
                [
                    'nursery_id' => $nursery->id,
                    'reason' => $validated['reason'],
                    'note' => $validated['note'] ?? null,
                    'recorded_by_user_id' => $user->id,
                ]
            );
        }

        $message = $childIds->count() . ' ' . ($childIds->count() === 1 ? 'child' : 'children') . ' marked absent ('
            . strtolower(ChildAbsence::REASONS[$validated['reason']]) . ').';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'count' => $childIds->count()]);
        }

        return back()->with('status', $message);
    }

    /** Take a child's absence back off (e.g. marked by mistake). */
    public function destroy(ChildAbsence $absence)
    {
        $user = Auth::user();
        $nursery = $user?->nursery ?? $user?->ownedNursery;
        abort_unless($nursery && (int) $absence->nursery_id === (int) $nursery->id, 403);
        $absence->delete();

        return request()->expectsJson() ? response()->json(['message' => 'Absence removed.']) : back()->with('status', 'Absence removed.');
    }
}
