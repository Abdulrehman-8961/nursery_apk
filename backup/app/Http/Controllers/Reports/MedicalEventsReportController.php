<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\DoctorVisit;
use App\Models\Health;
use App\Models\Medicine;
use App\Models\Temperature;
use App\Models\Vaccine;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MedicalEventsReportController extends Controller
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
    private function buildEvents(int $nurseryId, Carbon $from, Carbon $to, ?int $childId = null): array
    {
        $events = collect();

        $loadCommon = fn ($q) => $q->with(['user:id,name,role', 'room:id,name', 'children:id,name']);

        $health = $loadCommon(Health::query()->where('nursery_id', $nurseryId))
            ->whereBetween('recorded_at', [$from, $to])
            ->when($childId, fn ($q) => $q->whereHas('children', fn ($c) => $c->where('children.id', $childId)))
            ->get();
        foreach ($health as $m) {
            $events->push([
                'when' => $m->recorded_at ?? $m->created_at,
                'type' => 'health',
                'user' => $m->user?->name,
                'role' => $m->user?->role,
                'room' => $m->room?->name,
                'children' => $m->children->pluck('name')->implode(', '),
                'details' => trim(($m->health_type ? ('Type: ' . $m->health_type) : '') . ($m->note ? (' | ' . $m->note) : '')),
            ]);
        }

        $temps = $loadCommon(Temperature::query()->where('nursery_id', $nurseryId))
            ->whereBetween('recorded_at', [$from, $to])
            ->when($childId, fn ($q) => $q->whereHas('children', fn ($c) => $c->where('children.id', $childId)))
            ->get();
        foreach ($temps as $m) {
            $events->push([
                'when' => $m->recorded_at ?? $m->created_at,
                'type' => 'temperature',
                'user' => $m->user?->name,
                'role' => $m->user?->role,
                'room' => $m->room?->name,
                'children' => $m->children->pluck('name')->implode(', '),
                'details' => trim(($m->value !== null ? ('Temp: ' . $m->value . ' ' . $m->unit) : '') . ($m->note ? (' | ' . $m->note) : '')),
            ]);
        }

        $meds = $loadCommon(Medicine::query()->where('nursery_id', $nurseryId))
            ->whereBetween('recorded_at', [$from, $to])
            ->when($childId, fn ($q) => $q->whereHas('children', fn ($c) => $c->where('children.id', $childId)))
            ->get();
        foreach ($meds as $m) {
            $qty = $m->quantity ? ('Qty: ' . $m->quantity . ($m->unit ? (' ' . $m->unit) : '')) : '';
            $events->push([
                'when' => $m->recorded_at ?? $m->created_at,
                'type' => 'medicine',
                'user' => $m->user?->name,
                'role' => $m->user?->role,
                'room' => $m->room?->name,
                'children' => $m->children->pluck('name')->implode(', '),
                'details' => trim(($m->medicine ? ('Medicine: ' . $m->medicine) : '') . ($qty ? (' | ' . $qty) : '') . ($m->note ? (' | ' . $m->note) : '')),
            ]);
        }

        $vaccines = $loadCommon(Vaccine::query()->where('nursery_id', $nurseryId))
            ->whereBetween('recorded_at', [$from, $to])
            ->when($childId, fn ($q) => $q->whereHas('children', fn ($c) => $c->where('children.id', $childId)))
            ->get();
        foreach ($vaccines as $m) {
            $events->push([
                'when' => $m->recorded_at ?? $m->created_at,
                'type' => 'vaccine',
                'user' => $m->user?->name,
                'role' => $m->user?->role,
                'room' => $m->room?->name,
                'children' => $m->children->pluck('name')->implode(', '),
                'details' => trim(($m->vaccine ? ('Vaccine: ' . $m->vaccine) : '') . ($m->reaction ? (' | Reaction: ' . $m->reaction) : '') . ($m->note ? (' | ' . $m->note) : '')),
            ]);
        }

        $visits = $loadCommon(DoctorVisit::query()->where('nursery_id', $nurseryId))
            ->whereBetween('recorded_at', [$from, $to])
            ->when($childId, fn ($q) => $q->whereHas('children', fn ($c) => $c->where('children.id', $childId)))
            ->get();
        foreach ($visits as $m) {
            $events->push([
                'when' => $m->recorded_at ?? $m->created_at,
                'type' => 'doctor_visit',
                'user' => $m->user?->name,
                'role' => $m->user?->role,
                'room' => $m->room?->name,
                'children' => $m->children->pluck('name')->implode(', '),
                'details' => trim(($m->doctor ? ('Doctor: ' . $m->doctor) : '') . ($m->reaction ? (' | Reaction: ' . $m->reaction) : '') . ($m->notes ? (' | ' . $m->notes) : '')),
            ]);
        }

        return $events
            ->sortBy(fn ($e) => optional($e['when'])->timestamp ?? 0)
            ->values()
            ->all();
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

        $events = $this->buildEvents((int) $nursery->id, $from, $to, $childId);

        return view('reports.medical_events', [
            'nursery' => $nursery,
            'children' => $children,
            'events' => $events,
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

        $events = $this->buildEvents((int) $nursery->id, $from, $to, $childId);
        $filename = 'medical-events-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv';

        return response()->streamDownload(function () use ($events) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['When', 'Type', 'User', 'Role', 'Room', 'Children', 'Details']);
            foreach ($events as $e) {
                fputcsv($out, [
                    optional($e['when'])->format('Y-m-d H:i'),
                    $e['type'],
                    $e['user'],
                    $e['role'],
                    $e['room'],
                    $e['children'],
                    $e['details'],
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

        $events = $this->buildEvents((int) $nursery->id, $from, $to, $childId);

        $pdf = Pdf::loadView('pdf.medical_events', [
            'nursery' => $nursery,
            'from' => $from,
            'to' => $to,
            'events' => $events,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('medical-events-' . $from->toDateString() . '-to-' . $to->toDateString() . '.pdf');
    }
}

