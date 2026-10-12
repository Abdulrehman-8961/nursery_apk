<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Bottle;
use App\Models\Child;
use App\Models\Cup;
use App\Models\Solid;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MealsIntakeReportController extends Controller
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

        $bottles = Bottle::query()
            ->where('nursery_id', $nurseryId)
            ->with(['user:id,name,role', 'room:id,name', 'children:id,name'])
            ->whereBetween('served_at', [$from, $to])
            ->when($childId, fn ($q) => $q->whereHas('children', fn ($c) => $c->where('children.id', $childId)))
            ->get();
        foreach ($bottles as $m) {
            $events->push([
                'when' => $m->served_at ?? $m->created_at,
                'type' => 'bottle',
                'user' => $m->user?->name,
                'role' => $m->user?->role,
                'room' => $m->room?->name,
                'children' => $m->children->pluck('name')->implode(', '),
                'details' => trim(($m->quantity !== null ? ('Qty: ' . $m->quantity . ' ' . ($m->unit ?? '')) : '') . ($m->type ? (' | ' . $m->type) : '') . ($m->note ? (' | ' . $m->note) : '')),
                'quantity' => $m->quantity,
                'unit' => $m->unit,
            ]);
        }

        $solids = Solid::query()
            ->where('nursery_id', $nurseryId)
            ->with(['user:id,name,role', 'room:id,name', 'children:id,name'])
            ->whereBetween('start_time', [$from, $to])
            ->when($childId, fn ($q) => $q->whereHas('children', fn ($c) => $c->where('children.id', $childId)))
            ->get();
        foreach ($solids as $m) {
            $qty = $m->quantity_amount ? ('Qty: ' . $m->quantity_amount . ($m->quantity_unit ? (' ' . $m->quantity_unit) : '')) : '';
            $events->push([
                'when' => $m->start_time ?? $m->created_at,
                'type' => 'solid',
                'user' => $m->user?->name,
                'role' => $m->user?->role,
                'room' => $m->room?->name,
                'children' => $m->children->pluck('name')->implode(', '),
                'details' => trim(($m->solid_type ? ('Type: ' . $m->solid_type) : '') . ($m->food_item ? (' | Food: ' . $m->food_item) : '') . ($m->menu_type ? (' | Menu: ' . $m->menu_type) : '') . ($qty ? (' | ' . $qty) : '') . ($m->note ? (' | ' . $m->note) : '')),
                'quantity' => $m->quantity_amount,
                'unit' => $m->quantity_unit,
            ]);
        }

        $cups = Cup::query()
            ->where('nursery_id', $nurseryId)
            ->with(['user:id,name,role', 'room:id,name', 'children:id,name'])
            ->whereBetween('start_time', [$from, $to])
            ->when($childId, fn ($q) => $q->whereHas('children', fn ($c) => $c->where('children.id', $childId)))
            ->get();
        foreach ($cups as $m) {
            $events->push([
                'when' => $m->start_time ?? $m->created_at,
                'type' => 'cup',
                'user' => $m->user?->name,
                'role' => $m->user?->role,
                'room' => $m->room?->name,
                'children' => $m->children->pluck('name')->implode(', '),
                'details' => trim(($m->quantity !== null ? ('Qty: ' . $m->quantity . ' ' . ($m->unit ?? '')) : '') . ($m->cup_type ? (' | ' . $m->cup_type) : '') . ($m->note ? (' | ' . $m->note) : '')),
                'quantity' => $m->quantity,
                'unit' => $m->unit,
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

        return view('reports.meals_intake', [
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
        $filename = 'meals-intake-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv';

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

        $pdf = Pdf::loadView('pdf.meals_intake', [
            'nursery' => $nursery,
            'from' => $from,
            'to' => $to,
            'events' => $events,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('meals-intake-' . $from->toDateString() . '-to-' . $to->toDateString() . '.pdf');
    }
}
