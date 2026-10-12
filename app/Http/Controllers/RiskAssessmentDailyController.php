<?php

namespace App\Http\Controllers;

use App\Models\RiskAssessmentItem;
use App\Services\RiskAssessmentDailyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RiskAssessmentDailyController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function upsert(Request $request, RiskAssessmentDailyService $service)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'item_id' => ['required', 'integer', 'exists:risk_assessment_items,id'],
            'assessed_on' => ['required', 'date'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'ticked' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        $item = RiskAssessmentItem::where('id', (int) $validated['item_id'])
            ->where('nursery_id', $nursery->id)
            ->first();
        if (!$item) {
            abort(403);
        }

        $assessedOn = Carbon::parse($validated['assessed_on'])->startOfDay();
        $roomId = isset($validated['room_id']) ? (int) $validated['room_id'] : null;

        $log = $service->getOrCreateLog($nursery->id, $assessedOn, $roomId);
        $entry = $service->upsertEntry(
            $log,
            $item,
            (bool) ($validated['ticked'] ?? false),
            $validated['note'] ?? null,
            (int) $user->id
        );

        return response()->json([
            'message' => 'Saved.',
            'log_id' => $log->id,
            'entry_id' => $entry->id,
        ]);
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

