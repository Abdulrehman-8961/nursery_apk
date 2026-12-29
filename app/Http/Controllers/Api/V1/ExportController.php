<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers as Web;
use App\Models;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/exports/{key}/{id?} streams the same CSV/PDF files as the website, but with
 * bearer-token auth so the app can download and open them. Query parameters (date, from, to,
 * room_id, ...) are passed through to the web export action unchanged.
 *
 * Responses are files, not the JSON envelope (errors are still JSON).
 */
class ExportController extends ApiController
{
    /** key => [controller, method, model class for {id} or null] */
    private const EXPORTS = [
        'staff-document' => [Web\StaffDocumentController::class, 'download', Models\StaffDocument::class],
        'evacuation-map.pdf' => [Web\FireEvacuationMapController::class, 'downloadPdf', Models\FireEvacuationMapVersion::class],
        'evacuation-map-file' => [Web\FireEvacuationMapController::class, 'viewFile', Models\FireEvacuationMapVersion::class],
        'children.csv' => [Web\ChildController::class, 'exportCsv', null],
        'children.pdf' => [Web\ChildController::class, 'exportPdf', null],
        'no-text-contacts.pdf' => [Web\ChildController::class, 'noTextContactsPdf', null],
        'no-text-contacts.csv' => [Web\ChildController::class, 'noTextContactsCsv', null],
        'child-profile.pdf' => [Web\ChildController::class, 'downloadProfile', Models\Child::class],
        'child-about.pdf' => [Web\ChildController::class, 'downloadAbout', Models\Child::class],
        'child-today-logs.pdf' => [Web\ChildController::class, 'downloadTodayLogs', Models\Child::class],
        'child-menu-plan.pdf' => [Web\ChildMenuPlanController::class, 'download', Models\ChildMenuPlan::class],
        'progress-review.pdf' => [Web\ChildProgressReviewController::class, 'download', Models\ChildProgressReview::class],
        'staff-profile.pdf' => [Web\StaffController::class, 'downloadProfile', Models\User::class],
        'staff-blank-form.pdf' => [Web\StaffController::class, 'blankForm', null],
        'staff-contract.pdf' => [Web\StaffEmploymentController::class, 'downloadContract', Models\User::class],
        'staff-references.pdf' => [Web\StaffEmploymentController::class, 'downloadReferences', Models\User::class],
        'key-children.pdf' => [Web\StaffRecordsController::class, 'keyChildrenPrint', null],
        'document' => [Web\DocumentController::class, 'download', Models\Document::class],
        'schedule.csv' => [Web\DailyScheduleController::class, 'exportCsv', null],
        'schedule.pdf' => [Web\DailyScheduleController::class, 'exportPdf', null],
        'weekly-plan.csv' => [Web\WeeklyPlanController::class, 'exportCsv', null],
        'weekly-plan.pdf' => [Web\WeeklyPlanController::class, 'exportPdf', null],
        'low-stock.csv' => [Web\LowStockController::class, 'exportCsv', Models\LowStockList::class],
        'low-stock.pdf' => [Web\LowStockController::class, 'exportPdf', Models\LowStockList::class],
        'policy.pdf' => [Web\CompliancePolicyController::class, 'download', Models\CompliancePolicy::class],
        'risk-assessment.pdf' => [Web\ComplianceRiskAssessmentController::class, 'download', Models\ComplianceRiskAssessment::class],
        'incident-form.pdf' => [Web\ComplianceIncidentFormController::class, 'download', Models\IncidentReport::class],
        'safeguarding-concern.pdf' => [Web\SafeguardingConcernController::class, 'download', Models\SafeguardingConcern::class],
        'fire-drill.pdf' => [Web\FireSafetyController::class, 'downloadDrill', Models\FireDrill::class],
        'fire-drills.pdf' => [Web\FireSafetyController::class, 'downloadDrills', null],
        'fire-plan.pdf' => [Web\FireSafetyController::class, 'downloadPlan', null],
        'fire-risk-assessment.pdf' => [Web\FireRiskAssessmentController::class, 'download', Models\FireRiskAssessment::class],
        'outing-register.pdf' => [Web\OutingController::class, 'downloadRegister', Models\Outing::class],
        'outing-card.pdf' => [Web\OutingController::class, 'downloadCard', Models\Outing::class],
        'reports.summary.csv' => [Web\ReportsController::class, 'summaryExportCsv', null],
        'reports.attendance.csv' => [Web\ReportsController::class, 'attendanceExportCsv', null],
        'reports.incidents.csv' => [Web\Reports\IncidentReportController::class, 'exportCsv', null],
        'reports.incidents.pdf' => [Web\Reports\IncidentReportController::class, 'exportPdf', null],
        'reports.child-logs.csv' => [Web\Reports\ChildLogReportController::class, 'exportCsv', null],
        'reports.child-logs.pdf' => [Web\Reports\ChildLogReportController::class, 'exportPdf', null],
        'reports.staff-activity.csv' => [Web\Reports\StaffActivityReportController::class, 'exportCsv', null],
        'reports.staff-activity.pdf' => [Web\Reports\StaffActivityReportController::class, 'exportPdf', null],
        'reports.medical-events.csv' => [Web\Reports\MedicalEventsReportController::class, 'exportCsv', null],
        'reports.medical-events.pdf' => [Web\Reports\MedicalEventsReportController::class, 'exportPdf', null],
        'reports.meals-intake.csv' => [Web\Reports\MealsIntakeReportController::class, 'exportCsv', null],
        'reports.meals-intake.pdf' => [Web\Reports\MealsIntakeReportController::class, 'exportPdf', null],
        'reports.sleep.csv' => [Web\Reports\SleepReportController::class, 'exportCsv', null],
        'reports.sleep.pdf' => [Web\Reports\SleepReportController::class, 'exportPdf', null],
        'reports.risk-compliance.csv' => [Web\Reports\RiskAssessmentComplianceReportController::class, 'exportCsv', null],
        'reports.risk-compliance.pdf' => [Web\Reports\RiskAssessmentComplianceReportController::class, 'exportPdf', null],
        'reports.parent-communication.csv' => [Web\Reports\ParentCommunicationSummaryReportController::class, 'exportCsv', null],
        'reports.parent-communication.pdf' => [Web\Reports\ParentCommunicationSummaryReportController::class, 'exportPdf', null],
    ];

    public function index()
    {
        return ApiResponse::list(collect(self::EXPORTS)->map(fn ($export, $key) => [
            'key' => $key,
            'requires_id' => $export[2] !== null,
            'format' => str_ends_with($key, '.csv') ? 'csv' : (str_ends_with($key, '.pdf') ? 'pdf' : 'file'),
        ])->values());
    }

    public function download(Request $request, string $key, ?int $id = null)
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        if (in_array($key, ['reports.attendance.csv', 'reports.summary.csv'], true)) {
            $request->query->add(array_filter([
                'date_from' => $request->query('date_from', $request->query('from')),
                'date_to' => $request->query('date_to', $request->query('to')),
            ], fn ($value) => $value !== null));
        }
        abort_unless(isset(self::EXPORTS[$key]), 404, 'Unknown export.');
        [$controller, $method, $modelClass] = self::EXPORTS[$key];

        $models = [];
        if ($modelClass) {
            abort_unless($id, 404, 'This export needs a record id.');
            $model = $modelClass::query()->findOrFail($id);
            // Tenant check here as well as in the web action; 404 hides other nurseries' ids.
            if (array_key_exists('nursery_id', $model->getAttributes())) {
                abort_unless((int) $model->nursery_id === $this->nursery()->id, 404);
            }
            $models[] = $model;
        }

        $result = $this->forwarder()->call($controller, $method, $request->query(), [], $models, [], 'GET');

        return $result->response ?? ApiResponse::error('Export is not available.', 404);
    }
}
