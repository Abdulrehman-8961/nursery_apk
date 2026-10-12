<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Child;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Barryvdh\DomPDF\Facade\Pdf;

class AttendanceExceptionsReportController extends Controller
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

    private function buildRows(int $nurseryId, Carbon $from, Carbon $to, ?int $childId = null): array
    {
        $signRows = DB::table('sign_child')
            ->join('signs', 'signs.id', '=', 'sign_child.sign_id')
            ->where('signs.nursery_id', $nurseryId)
            ->whereBetween(DB::raw('DATE(COALESCE(signs.signed_at, signs.created_at))'), [$from->toDateString(), $to->toDateString()])
            ->when($childId, fn ($q) => $q->where('sign_child.child_id', $childId))
            ->select([
                'sign_child.child_id',
                DB::raw("DATE(COALESCE(signs.signed_at, signs.created_at)) as day"),
                DB::raw("MIN(CASE WHEN signs.sign_type = 'sign_in' THEN TIME(COALESCE(signs.signed_at, signs.created_at)) END) as arrive_time"),
                DB::raw("MAX(CASE WHEN signs.sign_type = 'sign_out' THEN TIME(COALESCE(signs.signed_at, signs.created_at)) END) as depart_time"),
                DB::raw("SUM(CASE WHEN signs.sign_type = 'sign_in' THEN 1 ELSE 0 END) as in_count"),
                DB::raw("SUM(CASE WHEN signs.sign_type = 'sign_out' THEN 1 ELSE 0 END) as out_count"),
            ])
            ->groupBy('sign_child.child_id', DB::raw("DATE(COALESCE(signs.signed_at, signs.created_at))"))
            ->orderBy('day', 'asc')
            ->get();

        $children = Child::query()
            ->where('nursery_id', $nurseryId)
            ->when($childId, fn ($q) => $q->where('id', $childId))
            ->get(['id', 'name'])
            ->keyBy('id');

        $rows = [];
        foreach ($signRows as $r) {
            $hasArrive = !empty($r->arrive_time);
            $hasDepart = !empty($r->depart_time);
            if ($hasArrive && $hasDepart) {
                continue;
            }

            $rows[] = [
                'day' => (string) $r->day,
                'child_id' => (int) $r->child_id,
                'child_name' => $children->get((int) $r->child_id)?->name ?? ('Child #' . (int) $r->child_id),
                'arrive' => $r->arrive_time ? substr((string) $r->arrive_time, 0, 5) : '',
                'depart' => $r->depart_time ? substr((string) $r->depart_time, 0, 5) : '',
                'in_count' => (int) $r->in_count,
                'out_count' => (int) $r->out_count,
                'issue' => $hasArrive && !$hasDepart ? 'Missing sign-out' : (!$hasArrive && $hasDepart ? 'Missing sign-in' : 'Missing sign-in/out'),
            ];
        }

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

        $rows = $this->buildRows((int) $nursery->id, $from, $to, $childId);

        $children = Child::query()
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('reports.attendance_exceptions', [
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

        $filename = 'attendance-exceptions-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Child', 'Arrive', 'Depart', 'Sign-ins', 'Sign-outs', 'Issue']);
            foreach ($rows as $r) {
                fputcsv($out, [$r['day'], $r['child_name'], $r['arrive'], $r['depart'], $r['in_count'], $r['out_count'], $r['issue']]);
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

        $pdf = Pdf::loadView('pdf.attendance_exceptions', [
            'nursery' => $nursery,
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('attendance-exceptions-' . $from->toDateString() . '-to-' . $to->toDateString() . '.pdf');
    }
}

