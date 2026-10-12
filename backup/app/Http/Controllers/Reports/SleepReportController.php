<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Sleep;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SleepReportController extends Controller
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

        $query = Sleep::query()
            ->where('nursery_id', $nursery->id)
            ->with(['user:id,name,role', 'room:id,name', 'children:id,name'])
            ->whereBetween('start_time', [$from, $to]);

        if ($childId) {
            $query->whereHas('children', fn ($c) => $c->where('children.id', $childId));
        }

        $sleeps = $query->orderBy('start_time', 'asc')->get();

        $totalsByDay = [];
        foreach ($sleeps as $s) {
            $day = optional($s->start_time ?? $s->created_at)->toDateString();
            $totalsByDay[$day] = ($totalsByDay[$day] ?? 0) + (int) ($s->duration_minutes ?? 0);
        }
        ksort($totalsByDay);

        return view('reports.sleep', [
            'nursery' => $nursery,
            'children' => $children,
            'sleeps' => $sleeps,
            'totalsByDay' => $totalsByDay,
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

        $query = Sleep::query()
            ->where('nursery_id', $nursery->id)
            ->with(['user:id,name,role', 'room:id,name', 'children:id,name'])
            ->whereBetween('start_time', [$from, $to]);

        if ($childId) {
            $query->whereHas('children', fn ($c) => $c->where('children.id', $childId));
        }

        $sleeps = $query->orderBy('start_time', 'asc')->get();

        $filename = 'sleep-report-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv';

        return response()->streamDownload(function () use ($sleeps) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Start', 'End', 'Duration (min)', 'User', 'Role', 'Room', 'Children', 'Note']);
            foreach ($sleeps as $s) {
                fputcsv($out, [
                    optional($s->start_time)->format('Y-m-d H:i'),
                    optional($s->end_time)->format('Y-m-d H:i'),
                    (int) ($s->duration_minutes ?? 0),
                    $s->user?->name,
                    $s->user?->role,
                    $s->room?->name,
                    $s->children->pluck('name')->implode(', '),
                    $s->note,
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
            'child_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = !empty($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->subDays(7)->startOfDay();
        $to = !empty($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();
        $childId = !empty($validated['child_id']) ? (int) $validated['child_id'] : null;

        $query = Sleep::query()
            ->where('nursery_id', $nursery->id)
            ->with(['user:id,name,role', 'room:id,name', 'children:id,name'])
            ->whereBetween('start_time', [$from, $to]);

        if ($childId) {
            $query->whereHas('children', fn ($c) => $c->where('children.id', $childId));
        }

        $sleeps = $query->orderBy('start_time', 'asc')->get();

        $pdf = Pdf::loadView('pdf.sleep_report', [
            'nursery' => $nursery,
            'from' => $from,
            'to' => $to,
            'sleeps' => $sleeps,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('sleep-report-' . $from->toDateString() . '-to-' . $to->toDateString() . '.pdf');
    }
}

