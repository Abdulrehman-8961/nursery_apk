<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\RiskAssessmentController as WebRiskAssessmentController;
use App\Http\Controllers\RiskAssessmentDailyController;
use App\Http\Requests\Api\V1\RiskCheckRequest;
use App\Support\Api\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RiskAssessmentController extends ApiController
{
    /**
     * Query: date (Y-m-d, default today). Items with this week's ticks and today's daily logs.
     */
    public function index(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        return ApiResponse::success($this->mobileData($this->mobile()->riskAssessment($request)));
    }

    /**
     * The website's "Print" of the weekly tick sheet (Mon–Fri ticks and Action Taken) as a PDF.
     * Query: date (Y-m-d, default today).
     */
    public function sheetPdf(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $data = $this->forwarder()->viewData(WebRiskAssessmentController::class, 'index', $request->only('date'));
        abort_unless($data, 404);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.risk_assessment_sheet', $data)
            ->setPaper('a4', 'landscape')
            ->download('risk-assessment-' . $data['weekStart'] . '.pdf');
    }

    /**
     * {type} = weekly | daily.
     */
    public function check(RiskCheckRequest $request, string $type)
    {
        $validated = $request->validated();

        $result = $type === 'daily'
            ? $this->forwarder()->call(RiskAssessmentDailyController::class, 'upsert', $validated)
            : $this->forwarder()->call(WebRiskAssessmentController::class, 'upsert', $validated);

        if (!$result->ok()) {
            return $result->errorResponse();
        }

        $date = $validated['assessed_on'] ?? $validated['week_start_date'] ?? null;
        $request->query->set('date', $date ? Carbon::parse($date)->toDateString() : null);

        return ApiResponse::success($this->mobileData($this->mobile()->riskAssessment($request)), $result->message ?: 'Saved.');
    }
}
