<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\StaffActionLog;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffActivityReportController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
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

    private function baseQuery($nurseryId, Carbon $from, Carbon $to)
    {
        return StaffActionLog::query()
            ->where('nursery_id', $nurseryId)
            ->with(['user:id,name,email,role', 'room:id,name'])
            ->whereRaw('COALESCE(occurred_at, created_at) >= ?', [$from->toDateTimeString()])
            ->whereRaw('COALESCE(occurred_at, created_at) <= ?', [$to->toDateTimeString()]);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'child_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'entity_type' => ['nullable', 'string', 'max:50'],
        ]);

        $from = !empty($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->subDays(7)->startOfDay();
        $to = !empty($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();

        $users = User::query()
            ->where('nursery_id', $nursery->id)
            ->whereIn('role', ['nursery', 'staff'])
            ->orderByRaw("FIELD(role, 'nursery', 'staff') ASC")
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        $children = Child::query()
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $entityTypes = StaffActionLog::query()
            ->where('nursery_id', $nursery->id)
            ->select('entity_type')
            ->distinct()
            ->orderBy('entity_type')
            ->pluck('entity_type')
            ->values();

        $query = $this->baseQuery($nursery->id, $from, $to);

        if (!empty($validated['user_id'])) {
            $query->where('user_id', (int) $validated['user_id']);
        }
        if (!empty($validated['child_id'])) {
            $query->whereJsonContains('child_ids', (int) $validated['child_id']);
        }
        if (!empty($validated['entity_type'])) {
            $query->where('entity_type', $validated['entity_type']);
        }

        $summaryByType = (clone $query)
            ->selectRaw('entity_type, count(*) as total')
            ->groupBy('entity_type')
            ->orderByRaw('total desc')
            ->get()
            ->keyBy('entity_type');

        $summaryByAction = (clone $query)
            ->selectRaw('action, count(*) as total')
            ->groupBy('action')
            ->orderByRaw('total desc')
            ->get()
            ->keyBy('action');

        $logs = $query
            ->orderByRaw('COALESCE(occurred_at, created_at) desc')
            ->paginate(50)
            ->withQueryString();

        return view('reports.staff_activity', [
            'nursery' => $nursery,
            'users' => $users,
            'children' => $children,
            'entityTypes' => $entityTypes,
            'logs' => $logs,
            'summaryByType' => $summaryByType,
            'summaryByAction' => $summaryByAction,
            'filters' => [
                'user_id' => $validated['user_id'] ?? null,
                'child_id' => $validated['child_id'] ?? null,
                'entity_type' => $validated['entity_type'] ?? null,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'child_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'entity_type' => ['nullable', 'string', 'max:50'],
        ]);

        $from = !empty($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->subDays(7)->startOfDay();
        $to = !empty($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();

        $query = $this->baseQuery($nursery->id, $from, $to);

        if (!empty($validated['user_id'])) {
            $query->where('user_id', (int) $validated['user_id']);
        }
        if (!empty($validated['child_id'])) {
            $query->whereJsonContains('child_ids', (int) $validated['child_id']);
        }
        if (!empty($validated['entity_type'])) {
            $query->where('entity_type', $validated['entity_type']);
        }

        $logs = $query->orderByRaw('COALESCE(occurred_at, created_at) asc')->get();

        $allChildIds = $logs->flatMap(fn ($l) => (array) ($l->child_ids ?? []))->filter()->unique()->values();
        $childrenById = Child::query()
            ->where('nursery_id', $nursery->id)
            ->whereIn('id', $allChildIds)
            ->get(['id', 'name'])
            ->keyBy('id');

        $filename = 'staff-activity-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv';

        return response()->streamDownload(function () use ($logs, $childrenById) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['When', 'User', 'Role', 'Room', 'Action', 'Type', 'Children', 'Details']);
            foreach ($logs as $log) {
                $when = $log->occurred_at ?? $log->created_at;
                $children = collect($log->child_ids ?? [])->map(function ($id) use ($childrenById) {
                    $child = $childrenById->get((int) $id);
                    return $child ? $child->name : ('#' . (int) $id);
                })->implode(', ');

                $meta = (array) ($log->meta ?? []);
                $details = collect([
                    !empty($meta['title']) ? ('Title: ' . $meta['title']) : null,
                    !empty($meta['type']) ? ('Type: ' . $meta['type']) : null,
                    !empty($meta['quantity']) ? ('Qty: ' . $meta['quantity'] . (!empty($meta['unit']) ? (' ' . $meta['unit']) : '')) : null,
                    !empty($meta['sign_type']) ? ('Sign: ' . $meta['sign_type']) : null,
                    !empty($meta['note']) ? ('Note: ' . $meta['note']) : null,
                    !empty($meta['body']) ? ('Body: ' . $meta['body']) : null,
                ])->filter()->implode(' | ');

                fputcsv($out, [
                    optional($when)->format('Y-m-d H:i'),
                    $log->user?->name ?? ('User #' . $log->user_id),
                    $log->user?->role ?? '',
                    $log->room?->name ?? '',
                    $log->action,
                    $log->entity_type,
                    $children,
                    $details,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'child_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'entity_type' => ['nullable', 'string', 'max:50'],
        ]);

        $from = !empty($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->subDays(7)->startOfDay();
        $to = !empty($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();

        $query = $this->baseQuery($nursery->id, $from, $to);

        if (!empty($validated['user_id'])) {
            $query->where('user_id', (int) $validated['user_id']);
        }
        if (!empty($validated['child_id'])) {
            $query->whereJsonContains('child_ids', (int) $validated['child_id']);
        }
        if (!empty($validated['entity_type'])) {
            $query->where('entity_type', $validated['entity_type']);
        }

        $logs = $query->orderByRaw('COALESCE(occurred_at, created_at) asc')->get();

        $allChildIds = $logs->flatMap(fn ($l) => (array) ($l->child_ids ?? []))->filter()->unique()->values();
        $childrenById = Child::query()
            ->where('nursery_id', $nursery->id)
            ->whereIn('id', $allChildIds)
            ->get(['id', 'name'])
            ->keyBy('id');

        $pdf = Pdf::loadView('pdf.staff_activity_report', [
            'nursery' => $nursery,
            'from' => $from,
            'to' => $to,
            'logs' => $logs,
            'childrenById' => $childrenById,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('staff-activity-' . $from->toDateString() . '-to-' . $to->toDateString() . '.pdf');
    }
}

