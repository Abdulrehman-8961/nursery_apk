<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Reports;
use App\Http\Controllers\ReportsController;
use App\Support\Api\ApiResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class ReportController extends ApiController
{
    private const REPORTS = [
        'attendance' => [ReportsController::class, 'attendance', 'reports.attendance'],
        'child-logs' => [Reports\ChildLogReportController::class, 'index', 'reports.child_logs'],
        'staff-activity' => [Reports\StaffActivityReportController::class, 'index', 'reports.staff_activity'],
        'incidents' => [Reports\IncidentReportController::class, 'index', 'reports.incident_logs'],
        'medical-events' => [Reports\MedicalEventsReportController::class, 'index', 'reports.medical_events'],
        'sleep' => [Reports\SleepReportController::class, 'index', 'reports.sleep'],
        'meals-intake' => [Reports\MealsIntakeReportController::class, 'index', 'reports.meals_intake'],
        'risk-compliance' => [Reports\RiskAssessmentComplianceReportController::class, 'index', 'reports.risk_compliance'],
        'parent-communication' => [Reports\ParentCommunicationSummaryReportController::class, 'index', 'reports.parent_communication_summary'],
        'attendance-exceptions' => [Reports\AttendanceExceptionsReportController::class, 'index', 'reports.attendance_exceptions'],
    ];

    public function show(Request $request, string $report)
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'], 'page' => ['nullable', 'integer', 'min:1']]);
        [$controller, $method, $view] = self::REPORTS[$report];
        $query = $request->query();
        $query['date_from'] = $request->query('from', now()->subDays(7)->toDateString());
        $query['date_to'] = $request->query('to', now()->toDateString());
        $data = $this->forwarder()->viewData($controller, $method, $query);
        abort_unless($data, 404);

        // Reuse the web report's displayed cells and filter options; its calculations and
        // permission checks remain in the existing report controller.
        $sections = view($view, $data)->renderSections();
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $dom->loadHTML('<?xml encoding="UTF-8">' . ($sections['content'] ?? ''));
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new \DOMXPath($dom);
        $text = fn ($node) => trim(preg_replace('/\s+/u', ' ', $node->textContent));
        $filters = [];
        foreach ($xpath->query('//form//select[@name] | //form//input[@name]') as $input) {
            $name = $input->getAttribute('name');
            if (in_array($name, ['_token', 'from', 'to', 'date_from', 'date_to'], true) || $input->getAttribute('type') === 'hidden') continue;
            $label = $xpath->query('.//label', $input->parentNode)->item(0);
            $field = ['key' => $name, 'label' => $label ? $text($label) : \Illuminate\Support\Str::headline($name), 'type' => $input->tagName === 'select' ? 'choice' : 'text'];
            if ($input->tagName === 'select') {
                $options = [];
                foreach ($input->getElementsByTagName('option') as $option) {
                    $options[$option->getAttribute('value')] = $text($option);
                }
                $field['options'] = (object) $options;
            }
            $filters[$name] = $field;
        }
        $tables = [];
        foreach ($xpath->query('//table') as $table) {
            $columns = [];
            foreach ($xpath->query('.//thead//th', $table) as $cell) $columns[] = $text($cell);
            if (!$columns) continue;
            $rows = [];
            foreach ($xpath->query('.//tbody/tr', $table) as $row) {
                $cells = [];
                foreach ($xpath->query('./td', $row) as $cell) $cells[] = $text($cell);
                if (count($cells) === count($columns)) $rows[] = $cells;
            }
            // The website card around the table gives the section its title and caption.
            $card = $xpath->query('ancestor::*[contains(concat(" ", normalize-space(@class), " "), " section-card ")][1]', $table)->item(0);
            $sectionTitle = $card ? $xpath->query('.//*[contains(@class, "section-title")]', $card)->item(0) : null;
            $sectionCaption = $card ? $xpath->query('.//*[contains(@class, "section-subtitle")]', $card)->item(0) : null;
            $tables[] = [
                'title' => $sectionTitle ? $text($sectionTitle) : null,
                'subtitle' => $sectionCaption ? $text($sectionCaption) : null,
                'columns' => $columns,
                'rows' => $rows,
            ];
        }
        // The website page heading ("Sleep report" / "Sleep sessions and totals.").
        $heading = $xpath->query('//*[contains(@class, "page-hero")]//h1')->item(0)
            ?? $xpath->query('//*[contains(@class, "section-title")]')->item(0);
        $headingCaption = $xpath->query('//*[contains(@class, "page-hero")]//p')->item(0)
            ?? $xpath->query('//*[contains(@class, "section-subtitle")]')->item(0);
        $page = max(1, $request->integer('page', 1));
        $lastPage = 1;
        foreach ($data as $value) {
            if ($value instanceof LengthAwarePaginator) $lastPage = max($lastPage, $value->lastPage());
        }
        if ($report === 'attendance') {
            $result = $this->forwarder()->call(ReportsController::class, 'attendanceData', $query + ['start' => ($page - 1) * 25, 'length' => 25], [], [], [], 'GET');
            $rows = collect($result->data['data'] ?? [])->map(fn ($row) => array_map(fn ($value) => html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'), array_values($row)))->all();
            $total = (int) ($result->data['recordsFiltered'] ?? 0);
            $tables = [[
                'title' => 'Results',
                'subtitle' => $total . ' record(s) found.',
                'columns' => ['When', 'Child', 'Room', 'Type', 'Staff', 'Notes'],
                'rows' => $rows,
            ]];
            $lastPage = max(1, (int) ceil($total / 25));
        }

        return ApiResponse::success([
            'title' => $heading ? $text($heading) : null,
            'subtitle' => $headingCaption ? $text($headingCaption) : null,
            'filters' => array_values($filters),
            'tables' => $tables,
            'page' => $page,
            'last_page' => $lastPage,
        ]);
    }

    /**
     * The website's weekly Attendance Sheet (Children → Attendance): rooms, Mon–Fri days and
     * each child's first arrival / last departure per day with medical alerts.
     * Query: date (any day of the week), room_id.
     */
    public function attendanceSheet(Request $request)
    {
        $data = $this->attendanceSheetData($request);

        return ApiResponse::success([
            'rooms' => collect($data['rooms'])->map(fn ($room) => ['id' => $room->id, 'name' => $room->name])->values(),
            'room_id' => $data['selectedRoomId'] ? (int) $data['selectedRoomId'] : null,
            'date' => $data['selectedDate'],
            'week_start' => $data['weekStart'],
            'days' => collect($data['weekDays'])->map(fn ($day) => $day->toDateString())->values(),
            'rows' => collect($data['rows'])->values(),
        ]);
    }

    /** The sheet's "Print", as a PDF. */
    public function attendanceSheetPdf(Request $request)
    {
        $data = $this->attendanceSheetData($request);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.attendance_sheet', $data)
            ->setPaper('a4', 'landscape')
            ->download('attendance-sheet-' . $data['weekStart'] . '.pdf');
    }

    private function attendanceSheetData(Request $request): array
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d'], 'room_id' => ['nullable', 'integer']]);
        $data = $this->forwarder()->viewData(ReportsController::class, 'attendanceSheet', $request->only(['date', 'room_id']));
        abort_unless($data, 404);

        return $data;
    }

    /**
     * The website's Reporting dashboard: rooms, the "Summary" counts by log type for the
     * chart, and "Recent activity". Query: room_id, date_from, date_to (default today).
     */
    public function dashboard(Request $request)
    {
        $request->validate([
            'room_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
        $data = $this->forwarder()->viewData(ReportsController::class, 'index', $request->only(['room_id', 'date_from', 'date_to']));
        abort_unless($data, 404);
        $query = ['room_id' => $data['selectedRoomId'], 'date_from' => $data['dateFrom'], 'date_to' => $data['dateTo']];
        $summary = $this->forwarder()->call(ReportsController::class, 'summary', array_filter($query), [], [], [], 'GET');

        return ApiResponse::success([
            'rooms' => collect($data['rooms'])->map(fn ($room) => ['id' => $room->id, 'name' => $room->name])->values(),
            'room_id' => $data['selectedRoomId'] ? (int) $data['selectedRoomId'] : null,
            'date_from' => $data['dateFrom'],
            'date_to' => $data['dateTo'],
            'summary' => array_values($summary->data['items'] ?? []),
            'recent' => collect($data['recent'])->map(fn ($row) => [
                'type' => $row['type'],
                'time' => \Illuminate\Support\Carbon::parse($row['time'])->toIso8601String(),
            ])->values(),
        ]);
    }
}
