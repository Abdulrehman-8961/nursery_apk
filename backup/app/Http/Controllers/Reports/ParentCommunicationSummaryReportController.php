<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\StaffActionLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParentCommunicationSummaryReportController extends Controller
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

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildRows(int $nurseryId, Carbon $from, Carbon $to, ?int $childId = null): array
    {
        $children = Child::query()
            ->where('nursery_id', $nurseryId)
            ->when($childId, fn ($q) => $q->where('id', $childId))
            ->get(['id', 'name', 'parent_email', 'parent_phone'])
            ->keyBy('id');

        $logs = StaffActionLog::query()
            ->where('nursery_id', $nurseryId)
            ->where('action', 'created')
            ->whereIn('entity_type', ['message', 'photo', 'diary'])
            ->whereRaw('COALESCE(occurred_at, created_at) >= ?', [$from->toDateTimeString()])
            ->whereRaw('COALESCE(occurred_at, created_at) <= ?', [$to->toDateTimeString()])
            ->when($childId, fn ($q) => $q->whereJsonContains('child_ids', $childId))
            ->get(['entity_type', 'child_ids', 'occurred_at', 'created_at']);

        $counts = [];
        foreach ($logs as $log) {
            $when = $log->occurred_at ?? $log->created_at;
            $day = optional($when)->toDateString() ?: '';
            $type = (string) $log->entity_type;
            foreach ((array) ($log->child_ids ?? []) as $cid) {
                $cid = (int) $cid;
                if (!$children->has($cid)) {
                    continue;
                }
                $key = $cid . '|' . $day;
                $counts[$key] = $counts[$key] ?? ['message' => 0, 'photo' => 0, 'diary' => 0];
                if (isset($counts[$key][$type])) {
                    $counts[$key][$type] += 1;
                }
            }
        }

        $rows = [];
        foreach ($children as $cid => $child) {
            foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $day) {
                $date = $day->toDateString();
                $key = $cid . '|' . $date;
                $c = $counts[$key] ?? ['message' => 0, 'photo' => 0, 'diary' => 0];
                $total = (int) $c['message'] + (int) $c['photo'] + (int) $c['diary'];
                if ($total === 0) {
                    continue;
                }
                $rows[] = [
                    'day' => $date,
                    'child_id' => (int) $cid,
                    'child_name' => $child->name,
                    'parent_email' => $child->parent_email,
                    'parent_phone' => $child->parent_phone,
                    'messages' => (int) $c['message'],
                    'photos' => (int) $c['photo'],
                    'diaries' => (int) $c['diary'],
                    'total' => $total,
                ];
            }
        }

        usort($rows, fn ($a, $b) => strcmp($a['day'], $b['day']) ?: strcmp($a['child_name'], $b['child_name']));
        return $rows;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'child_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = !empty($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->subDays(7)->startOfDay();
        $to = !empty($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();
        $childId = !empty($validated['child_id']) ? (int) $validated['child_id'] : null;

        $children = Child::query()
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $rows = $this->buildRows((int) $nursery->id, $from, $to, $childId);

        return view('reports.parent_communication_summary', [
            'nursery' => $nursery,
            'children' => $children,
            'rows' => $rows,
            'filters' => [
                'child_id' => $childId,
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
            'child_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = !empty($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->subDays(7)->startOfDay();
        $to = !empty($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();
        $childId = !empty($validated['child_id']) ? (int) $validated['child_id'] : null;

        $rows = $this->buildRows((int) $nursery->id, $from, $to, $childId);
        $filename = 'parent-communication-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Child', 'Parent email', 'Parent phone', 'Messages', 'Photos', 'Diaries', 'Total']);
            foreach ($rows as $r) {
                fputcsv($out, [$r['day'], $r['child_name'], $r['parent_email'], $r['parent_phone'], $r['messages'], $r['photos'], $r['diaries'], $r['total']]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'child_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = !empty($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->subDays(7)->startOfDay();
        $to = !empty($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();
        $childId = !empty($validated['child_id']) ? (int) $validated['child_id'] : null;

        $rows = $this->buildRows((int) $nursery->id, $from, $to, $childId);

        $pdf = Pdf::loadView('pdf.parent_communication_summary', [
            'nursery' => $nursery,
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('parent-communication-' . $from->toDateString() . '-to-' . $to->toDateString() . '.pdf');
    }
}

