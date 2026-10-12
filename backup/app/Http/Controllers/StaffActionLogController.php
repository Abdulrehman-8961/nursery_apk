<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\StaffActionLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffActionLogController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? null) !== 'nursery') {
            abort(403);
        }

        $nursery = $user->ownedNursery ?? $user->nursery;
        if (!$nursery) {
            abort(403);
        }

        $validated = $request->validate([
            'staff_user_id' => ['nullable', 'integer'],
            'child_id' => ['nullable', 'integer'],
            'entity_type' => ['nullable', 'string', 'max:50'],
            'action' => ['nullable', 'string', 'max:20'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $query = StaffActionLog::query()
            ->with(['user:id,name,email', 'room:id,name'])
            ->where('nursery_id', $nursery->id);

        if (!empty($validated['staff_user_id'])) {
            $query->where('user_id', (int) $validated['staff_user_id']);
        }

        if (!empty($validated['child_id'])) {
            $query->whereJsonContains('child_ids', (int) $validated['child_id']);
        }

        if (!empty($validated['entity_type'])) {
            $query->where('entity_type', $validated['entity_type']);
        }

        if (!empty($validated['action'])) {
            $query->where('action', $validated['action']);
        }

        if (!empty($validated['date_from'])) {
            $query->whereRaw('COALESCE(occurred_at, created_at) >= ?', [$validated['date_from'] . ' 00:00:00']);
        }

        if (!empty($validated['date_to'])) {
            $query->whereRaw('COALESCE(occurred_at, created_at) <= ?', [$validated['date_to'] . ' 23:59:59']);
        }

        $logs = $query
            ->orderByRaw('COALESCE(occurred_at, created_at) desc')
            ->paginate(50)
            ->withQueryString();

        $staffUsers = User::query()
            ->where('nursery_id', $nursery->id)
            ->where('role', 'staff')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $childIds = [];
        foreach ($logs as $log) {
            foreach ((array) ($log->child_ids ?? []) as $childId) {
                $childIds[] = (int) $childId;
            }
        }
        $childIds = array_values(array_unique(array_filter($childIds)));

        $childrenById = Child::query()
            ->where('nursery_id', $nursery->id)
            ->whereIn('id', $childIds)
            ->get(['id', 'name'])
            ->keyBy('id');

        $entityTypes = StaffActionLog::query()
            ->where('nursery_id', $nursery->id)
            ->select('entity_type')
            ->distinct()
            ->orderBy('entity_type')
            ->pluck('entity_type')
            ->values();

        return view('staff_action_logs.index', [
            'logs' => $logs,
            'staffUsers' => $staffUsers,
            'childrenById' => $childrenById,
            'entityTypes' => $entityTypes,
            'filters' => $validated,
        ]);
    }
}

