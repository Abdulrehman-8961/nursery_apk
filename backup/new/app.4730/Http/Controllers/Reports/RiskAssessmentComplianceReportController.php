<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\RiskAssessmentCheck;
use App\Models\RiskAssessmentItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiskAssessmentComplianceReportController extends Controller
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
     * @return array{
     *     nursery:\App\Models\Nursery,
     *     from:Carbon,
     *     to:Carbon,
     *     filters:array{from:string,to:string},
     *     reportRows:array<int, array{
     *         date:string,
     *         total_items:int,
     *         ticked:?int,
     *         completion_percent:?int,
     *         updated_by_users:?int,
     *         is_trackable:bool
     *     }>
     * }
     */
    private function buildReportPayload(Request $request): array
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $nursery->loadMissing('owner:id,email');

        [$from, $to] = $this->resolveDateRange($request);

        return [
            'nursery' => $nursery,
            'from' => $from,
            'to' => $to,
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'reportRows' => $this->buildReportRows((int) $nursery->id, $from, $to),
        ];
    }

    /**
     * @return array{0:Carbon,1:Carbon}
     */
    private function resolveDateRange(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = !empty($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : now()->subDays(7)->startOfDay();

        $to = !empty($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [
                $to->copy()->startOfDay(),
                $from->copy()->endOfDay(),
            ];
        }

        return [$from, $to];
    }

    /**
     * @return array<int, array{
     *     date:string,
     *     total_items:int,
     *     ticked:?int,
     *     completion_percent:?int,
     *     updated_by_users:?int,
     *     is_trackable:bool
     * }>
     */
    private function buildReportRows(int $nurseryId, Carbon $from, Carbon $to): array
    {
        $activeItemIds = RiskAssessmentItem::query()
            ->where('nursery_id', $nurseryId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id');

        $totalTrackedItems = $activeItemIds->count();

        $dates = collect(CarbonPeriod::create(
            $from->copy()->startOfDay(),
            $to->copy()->startOfDay()
        ))->map(fn (Carbon $date) => $date->copy())->values();

        $weekStartDates = $dates
            ->map(fn (Carbon $date) => $date->copy()->startOfWeek(Carbon::MONDAY)->toDateString())
            ->unique()
            ->values();

        $checksByWeekStart = collect();

        if ($totalTrackedItems > 0 && $weekStartDates->isNotEmpty()) {
            $checksByWeekStart = RiskAssessmentCheck::query()
                ->where('nursery_id', $nurseryId)
                ->whereIn('risk_assessment_item_id', $activeItemIds->all())
                ->whereIn('week_start_date', $weekStartDates->all())
                ->orderBy('week_start_date')
                ->orderBy('risk_assessment_item_id')
                ->get([
                    'week_start_date',
                    'mon',
                    'tue',
                    'wed',
                    'thu',
                    'fri',
                    'updated_by',
                ])
                ->groupBy(fn (RiskAssessmentCheck $check) => $check->week_start_date->toDateString());
        }

        return $dates->map(function (Carbon $date) use ($checksByWeekStart, $totalTrackedItems) {
            $dayColumn = $this->dayColumnForDate($date);

            if ($dayColumn === null) {
                return [
                    'date' => $date->toDateString(),
                    'total_items' => $totalTrackedItems,
                    'ticked' => null,
                    'completion_percent' => null,
                    'updated_by_users' => null,
                    'is_trackable' => false,
                ];
            }

            /** @var Collection<int, RiskAssessmentCheck> $checksForWeek */
            $checksForWeek = collect(
                $checksByWeekStart->get($date->copy()->startOfWeek(Carbon::MONDAY)->toDateString(), [])
            );

            $checkedItemsForDay = $checksForWeek->filter(
                fn (RiskAssessmentCheck $check) => (bool) $check->{$dayColumn}
            );

            $tickedCount = $checkedItemsForDay->count();
            $completionPercent = $totalTrackedItems > 0
                ? (int) round(($tickedCount / $totalTrackedItems) * 100)
                : 0;

            return [
                'date' => $date->toDateString(),
                'total_items' => $totalTrackedItems,
                'ticked' => $tickedCount,
                'completion_percent' => $completionPercent,
                'updated_by_users' => $checkedItemsForDay
                    ->pluck('updated_by')
                    ->filter()
                    ->unique()
                    ->count(),
                'is_trackable' => true,
            ];
        })->all();
    }

    private function dayColumnForDate(Carbon $date): ?string
    {
        return match ($date->dayOfWeekIso) {
            1 => 'mon',
            2 => 'tue',
            3 => 'wed',
            4 => 'thu',
            5 => 'fri',
            default => null,
        };
    }

    public function index(Request $request)
    {
        $payload = $this->buildReportPayload($request);

        return view('reports.risk_compliance', [
            'nursery' => $payload['nursery'],
            'reportRows' => $payload['reportRows'],
            'filters' => $payload['filters'],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $payload = $this->buildReportPayload($request);
        $filename = 'risk-compliance-' . $payload['from']->toDateString() . '-to-' . $payload['to']->toDateString() . '.csv';

        return response()->streamDownload(function () use ($payload) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Total items', 'Ticked', 'Completion %', 'Updated by (users)']);

            foreach ($payload['reportRows'] as $row) {
                fputcsv($out, [
                    $row['date'],
                    $row['total_items'],
                    $row['is_trackable'] ? $row['ticked'] : '',
                    $row['is_trackable'] ? $row['completion_percent'] : '',
                    $row['is_trackable'] ? $row['updated_by_users'] : '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $payload = $this->buildReportPayload($request);

        $pdf = Pdf::loadView('pdf.risk_compliance', [
            'nursery' => $payload['nursery'],
            'from' => $payload['from'],
            'to' => $payload['to'],
            'reportRows' => $payload['reportRows'],
        ])->setPaper('a4', 'portrait');

        return $pdf->download(
            'risk-compliance-' . $payload['from']->toDateString() . '-to-' . $payload['to']->toDateString() . '.pdf'
        );
    }
}
