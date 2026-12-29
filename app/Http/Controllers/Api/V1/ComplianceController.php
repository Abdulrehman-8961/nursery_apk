<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\CompliancePolicyController;
use App\Http\Controllers\ComplianceRiskAssessmentController;
use App\Http\Requests\Api\V1\ListRequest;
use App\Http\Resources\V1\RecordResource;
use App\Models\CompliancePolicy;
use App\Models\ComplianceRiskAssessment;
use App\Models\FireDrill;
use App\Models\FireEvacuationMapVersion;
use App\Models\IncidentReport;
use App\Models\FireRiskAssessment;
use App\Models\Outing;
use App\Models\SafeguardingConcern;
use App\Support\Api\ApiResponse;
use App\Support\Api\ComplianceForms;
use App\Support\Api\ComplianceListPages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Compliance / Ofsted evidence for the app: lists, and the website's own create / edit /
 * delete forms described by ComplianceForms (policies, safeguarding, fire drills, fire risk
 * assessments, fire plan, evacuation maps, accident / incident forms, outings).
 * PDFs are available from /api/v1/exports.
 */
class ComplianceController extends ApiController
{
    /** resource => [model, order column] */
    private const RESOURCES = [
        'risk-items' => [\App\Models\RiskAssessmentItem::class, 'sort_order'],
        'policies' => [CompliancePolicy::class, 'title'],
        'risk-assessments' => [ComplianceRiskAssessment::class, 'assessed_on'],
        'safeguarding-concerns' => [SafeguardingConcern::class, 'occurred_at'],
        'fire-drills' => [FireDrill::class, 'drill_date'],
        'fire-risk-assessments' => [FireRiskAssessment::class, 'assessment_date'],
        'outings' => [Outing::class, 'outing_date'],
        'incident-forms' => [IncidentReport::class, 'recorded_at'],
        'evacuation-maps' => [FireEvacuationMapVersion::class, 'version'],
    ];

    public function index(ListRequest $request, string $resource)
    {
        abort_if($resource === 'risk-items' && $request->user()->role !== 'nursery', 403);
        [$model, $orderBy] = $this->resolve($resource);
        // The website's list filters: form type, assessment frequency and drill dates.
        $filters = $request->validated() + $request->validate([
            'record_type' => ['nullable', 'in:accident,incident,existing_injury'],
            'frequency' => ['nullable', 'in:daily,weekly,monthly,annual,additional'],
            'due' => ['nullable', 'boolean'],
        ]);

        $records = $model::query()
            ->with(ComplianceListPages::with($resource))
            ->where('nursery_id', $this->nursery()->id)
            // Policies are listed by section, then title, as on the website.
            ->when($resource === 'policies', fn ($query) => $query->orderBy('category'))
            ->when($resource === 'safeguarding-concerns' && !empty($filters['child_id']), fn ($query) => $query->where('child_id', $filters['child_id']))
            // Only the compliance injury forms, not every incident report log.
            ->when($resource === 'incident-forms', fn ($query) => $query->whereNotNull('form_status')->whereIn('record_type', ['accident', 'incident', 'existing_injury']))
            ->when($resource === 'incident-forms' && !empty($filters['record_type']), fn ($query) => $query->where('record_type', $filters['record_type']))
            ->when($resource === 'risk-assessments' && !empty($filters['frequency']), fn ($query) => $query->where('frequency', $filters['frequency']))
            ->when($resource === 'policies' && $request->boolean('due'), fn ($query) => $query->whereDate('next_review_at', '<=', today()))
            ->when($resource === 'fire-drills' && !empty($filters['from']), fn ($query) => $query->whereDate('drill_date', '>=', $filters['from']))
            ->when($resource === 'fire-drills' && !empty($filters['to']), fn ($query) => $query->whereDate('drill_date', '<=', $filters['to']))
            ->orderBy($orderBy, in_array($resource, ['policies', 'risk-items'], true) ? 'asc' : 'desc')
            ->orderByDesc('id')
            ->paginate($request->perPage());

        // Each record also carries the website table's columns and buttons ("web"), and the
        // list carries the page's heading, stats and buttons ("page").
        $records->setCollection($records->getCollection()->map(fn (Model $record) => (new RecordResource($record))->resolve()
            + ['web' => ComplianceListPages::row($resource, $record)]));

        return ApiResponse::list($records, null, 'OK', [
            'resource' => $resource,
            'page' => ComplianceListPages::page($resource, $this->nursery(), $filters, $records->total()),
        ]);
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

    /**
     * The website form for a resource, with the record's current values (?id=) or the
     * website's defaults for a new one. Singletons (fire-plan) need no id.
     */
    public function form(Request $request, string $resource)
    {
        abort_if($resource === 'risk-items' && $request->user()->role !== 'nursery', 403);
        $request->validate(['id' => ['nullable', 'integer']]);

        return ApiResponse::success(ComplianceForms::schema($resource, $this->nursery(), $this->record($resource, $request->integer('id') ?: null)));
    }

    public function store(Request $request, string $resource)
    {
        $definition = ComplianceForms::get($resource);
        abort_unless(isset($definition['store']), 405, 'This record can only be edited.');
        $model = $definition['model'];
        $nurseryId = $this->nursery()->id;
        $lastId = (int) $model::where('nursery_id', $nurseryId)->max('id');

        // As on the website, starting a risk assessment that was already started today
        // reopens that unfinished one instead of making a copy.
        $existing = $resource === 'risk-assessments'
            ? ComplianceRiskAssessmentController::reusableDraft($nurseryId, $this->input($request))
            : null;
        if ($existing) {
            return ApiResponse::success(new RecordResource($existing), 'Carry on with ' . $existing->title . '.');
        }

        $this->forwarder()->call($definition['store'][0], $definition['store'][1], $this->input($request), $request->allFiles());

        $record = $model::where('nursery_id', $nurseryId)->where('id', '>', $lastId)->latest('id')->firstOrFail();

        return ApiResponse::created(new RecordResource($record), $definition['title'] . ' saved.');
    }

    public function update(Request $request, string $resource, ?int $id = null)
    {
        $definition = ComplianceForms::get($resource);
        abort_unless(isset($definition['update']), 405, 'This record cannot be edited.');
        $record = $this->record($resource, $id);
        abort_unless($record || ($definition['singleton'] ?? false), 404);

        $this->forwarder()->call($definition['update'][0], $definition['update'][1], $this->input($request), $request->allFiles(), array_filter([$record]), [], 'PUT');

        $fresh = $this->record($resource, $id);

        return ApiResponse::success($fresh ? new RecordResource($fresh) : null, $definition['title'] . ' updated.');
    }

    public function destroy(string $resource, int $id)
    {
        $definition = ComplianceForms::get($resource);
        abort_unless(isset($definition['destroy']), 405, 'This record cannot be deleted from the app.');
        $record = $this->record($resource, $id) ?? abort(404);

        $this->forwarder()->call($definition['destroy'][0], $definition['destroy'][1], [], [], [$record], [], 'DELETE');

        return ApiResponse::success(null, $definition['title'] . ' removed.');
    }

    /** "Reviewed, no changes": keeps the version and moves the review dates (owner only). */
    public function reviewPolicy(Request $request, int $id)
    {
        $policy = $this->record('policies', $id) ?? abort(404);
        $this->forwarder()->call(CompliancePolicyController::class, 'review', $request->only('reviewed_at', 'next_review_at'), [], [$policy]);

        return ApiResponse::success(new RecordResource($policy->fresh()), 'Policy reviewed with no changes.');
    }

    public function policyHistory(int $id)
    {
        $policy = $this->record('policies', $id) ?? abort(404);

        return ApiResponse::list($policy->versions()->get()->map(fn ($version) => [
            'id' => $version->id,
            'version' => $version->version,
            'effective_date' => optional($version->effective_date)->toDateString(),
            'reviewed_at' => optional($version->reviewed_at)->toDateString(),
            'change_summary' => $version->change_summary,
            'created_at' => optional($version->created_at)->toIso8601String(),
            'content_text' => data_get($version->content, 'text'),
        ])->values());
    }

    private function record(string $resource, ?int $id): ?Model
    {
        $definition = ComplianceForms::get($resource);
        $query = $definition['model']::where('nursery_id', $this->nursery()->id);

        if ($definition['singleton'] ?? false) {
            return $query->first();
        }

        return $id ? $query->findOrFail($id) : null;
    }

    /** Form fields as the website posts them (nested arrays stay arrays). */
    private function input(Request $request): array
    {
        return collect($request->except(['_method']))
            ->reject(fn ($value) => $value instanceof \Illuminate\Http\UploadedFile)
            ->all();
    }
}
