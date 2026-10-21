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
            $tables[] = ['columns' => $columns, 'rows' => $rows];
        }
        $page = max(1, $request->integer('page', 1));
        $lastPage = 1;
        foreach ($data as $value) {
            if ($value instanceof LengthAwarePaginator) $lastPage = max($lastPage, $value->lastPage());
        }
        if ($report === 'attendance') {
            $result = $this->forwarder()->call(ReportsController::class, 'attendanceData', $query + ['start' => ($page - 1) * 25, 'length' => 25], [], [], [], 'GET');
            $rows = collect($result->data['data'] ?? [])->map(fn ($row) => array_map(fn ($value) => html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'), array_values($row)))->all();
            $tables = [['columns' => ['When', 'Child', 'Room', 'Type', 'Staff', 'Notes'], 'rows' => $rows]];
            $lastPage = max(1, (int) ceil(($result->data['recordsFiltered'] ?? 0) / 25));
        }

        return ApiResponse::success(['filters' => array_values($filters), 'tables' => $tables, 'page' => $page, 'last_page' => $lastPage]);
    }
}
