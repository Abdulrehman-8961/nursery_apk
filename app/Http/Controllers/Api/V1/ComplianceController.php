<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\ListRequest;
use App\Http\Resources\V1\RecordResource;
use App\Models\CompliancePolicy;
use App\Models\ComplianceRiskAssessment;
use App\Models\FireDrill;
use App\Models\FireRiskAssessment;
use App\Models\Outing;
use App\Models\SafeguardingConcern;
use App\Support\Api\ApiResponse;

/**
 * Read-only compliance / Ofsted evidence for the app. These records are created and edited
 * through the web forms; PDFs are available from /api/v1/exports.
 */
class ComplianceController extends ApiController
{
    /** resource => [model, order column] */
    private const RESOURCES = [
        'policies' => [CompliancePolicy::class, 'title'],
        'risk-assessments' => [ComplianceRiskAssessment::class, 'assessed_on'],
        'safeguarding-concerns' => [SafeguardingConcern::class, 'occurred_at'],
        'fire-drills' => [FireDrill::class, 'drill_date'],
        'fire-risk-assessments' => [FireRiskAssessment::class, 'assessment_date'],
        'outings' => [Outing::class, 'outing_date'],
    ];

    public function index(ListRequest $request, string $resource)
    {
        [$model, $orderBy] = $this->resolve($resource);
        $filters = $request->validated();

        $records = $model::query()
            ->where('nursery_id', $this->nursery()->id)
            ->when($resource === 'safeguarding-concerns' && !empty($filters['child_id']), fn ($query) => $query->where('child_id', $filters['child_id']))
            ->orderBy($orderBy, $resource === 'policies' ? 'asc' : 'desc')
            ->orderByDesc('id')
            ->paginate($request->perPage());

        return ApiResponse::list($records, RecordResource::class, 'OK', ['resource' => $resource]);
    }

    public function show(string $resource, int $id)
    {
        [$model] = $this->resolve($resource);
        $record = $model::where('nursery_id', $this->nursery()->id)->findOrFail($id);

        return ApiResponse::success(new RecordResource($record));
    }

    private function resolve(string $resource): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404, 'Unknown compliance resource.');

        return self::RESOURCES[$resource];
    }
}
