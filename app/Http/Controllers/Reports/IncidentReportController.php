<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\StaffActionLog;
use App\Models\IncidentReport;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncidentReportController extends Controller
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
            'user_id' => ['nullable', 'integer'],
        ]);

        $from = !empty($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : now()->subDays(7)->startOfDay();

        $to = !empty($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : now()->endOfDay();

        $query = IncidentReport::query()
            ->where('nursery_id', $nursery->id)
            ->with([
                'children:id,name',
                'room:id,name',
                'user:id,name,email,role',
            ])
            ->whereBetween('created_at', [$from, $to]);

        if (!empty($validated['user_id'])) {
            $query->where('user_id', (int) $validated['user_id']);
        }

        if (!empty($validated['child_id'])) {
            $query->whereHas('children', function ($q) use ($validated) {
                $q->where('children.id', (int) $validated['child_id']);
            });
        }

        $logs = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        $children = Child::query()
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $users = User::query()
            ->where('nursery_id', $nursery->id)
            ->whereIn('role', ['nursery', 'staff'])
            ->orderByRaw("FIELD(role, 'nursery', 'staff') ASC")
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return view('reports.incident_logs', [
            'nursery' => $nursery,
            'logs' => $logs,
            'children' => $children,
            'users' => $users,
            'filters' => [
                'child_id' => $validated['child_id'] ?? null,
                'user_id' => $validated['user_id'] ?? null,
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
            'user_id' => ['nullable', 'integer'],
        ]);

        $from = !empty($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : now()->subDays(7)->startOfDay();

        $to = !empty($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : now()->endOfDay();

        $query = IncidentReport::query()
            ->where('nursery_id', $nursery->id)
            ->with(['children:id,name', 'room:id,name', 'user:id,name,email,role'])
            ->whereBetween('created_at', [$from, $to]);

        if (!empty($validated['user_id'])) {
            $query->where('user_id', (int) $validated['user_id']);
        }

        if (!empty($validated['child_id'])) {
            $query->whereHas('children', function ($q) use ($validated) {
                $q->where('children.id', (int) $validated['child_id']);
            });
        }

        $logs = $query->orderBy('id', 'desc')->get();

        $filename = 'incident-report-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv';

        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['When', 'Title', 'Notes', 'User', 'Role', 'Room', 'Children']);

            foreach ($logs as $log) {
                $children = $log->children?->pluck('name')->implode(', ') ?? '';

                fputcsv($out, [
                    optional($log->created_at)->format('Y-m-d H:i'),
                    $log->title ?? '',
                    $log->notes ?? '',
                    $log->user?->name ?? ('User #' . $log->user_id),
                    $log->user?->role ?? '',
                    $log->room?->name ?? '',
                    $children,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'child_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'user_id' => ['nullable', 'integer'],
        ]);

        $from = !empty($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : now()->subDays(7)->startOfDay();

        $to = !empty($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : now()->endOfDay();

        $query = IncidentReport::query()
            ->where('nursery_id', $nursery->id)
            ->with([
                'children:id,name',
                'room:id,name',
                'user:id,name,email,role',
            ])
            ->whereBetween('created_at', [$from, $to]);

        if (!empty($validated['user_id'])) {
            $query->where('user_id', (int) $validated['user_id']);
        }

        if (!empty($validated['child_id'])) {
            $query->whereHas('children', function ($q) use ($validated) {
                $q->where('children.id', (int) $validated['child_id']);
            });
        }

        $logs = $query->orderBy('id', 'desc')->get();

        $pdf = Pdf::loadView('pdf.incident_report', [
            'nursery' => $nursery,
            'from' => $from,
            'to' => $to,
            'logs' => $logs,
        ])->setPaper('a4', 'landscape');

        return $pdf->download(
            'incident-report-' . $from->toDateString() . '-to-' . $to->toDateString() . '.pdf'
        );
    }
}
