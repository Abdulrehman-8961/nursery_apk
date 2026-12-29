<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ChildProgressReviewController;
use App\Http\Controllers\TrackingController as WebTrackingController;
use App\Models\Child;
use App\Models\ChildProgressReview;
use App\Models\User;
use App\Support\Api\ApiResponse;
use App\Support\Api\PublicFile;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The website's Tracking section: Termly Tracking, Termly Reminders, 27 Month Check and
 * Learning Evidence (read from the website pages' own data), plus the termly and
 * 27-month progress reviews (written through the web ChildProgressReviewController).
 */
class TrackingController extends ApiController
{
    private const PAGES = [
        'termly-tracking' => 'termlyTracking',
        'termly-reminders' => 'termlyReminders',
        '27-month-check' => 'twentySevenMonthCheck',
        'learning-evidence' => 'learningEvidence',
    ];

    public function page(string $page)
    {
        abort_unless(isset(self::PAGES[$page]), 404, 'Unknown tracking page.');
        $data = $this->forwarder()->viewData(WebTrackingController::class, self::PAGES[$page]);
        abort_if($data === null, 404, 'Tracking is not available for this account.');

        return ApiResponse::success(match ($page) {
            'termly-tracking' => [
                'stats' => $data['stats'],
                'rows' => collect($data['rows'])->map(fn (array $row) => [
                    'child' => $this->child($row['child']),
                    'observations' => $row['observations'],
                    'portfolio' => $row['portfolio'],
                    'status' => $row['status'],
                    'is_complete' => str_contains($row['badge_class'], 'success'),
                    'completion' => $row['completion'],
                    'term' => $row['term'],
                    'latest_review' => $row['latest_review'] ? $this->reviewSummary($row['latest_review']) : null,
                ])->values(),
            ],
            'termly-reminders' => [
                'stats' => $data['stats'],
                'rows' => collect($data['rows'])->map(fn (array $row) => [
                    'child' => $this->child($row['child']),
                    'detail' => $row['detail'],
                    'status' => $row['status'],
                    'needs_review' => $row['needs_review'],
                ])->values(),
            ],
            '27-month-check' => [
                'stats' => $data['stats'],
                'rows' => collect($data['rows'])->map(fn (array $row) => [
                    'child' => $this->child($row['child']),
                    'age_months' => $row['age_months'],
                    'status' => $row['status'],
                    'tone' => $this->tone($row['badge_class']),
                    'needs_review' => $row['needs_review'],
                    'latest_review' => $row['latest_review'] ? $this->reviewSummary($row['latest_review']) : null,
                ])->values(),
            ],
            'learning-evidence' => [
                'stats' => $data['stats'],
                'observations' => $this->evidence($data['recentObservations'], 'observations'),
                'milestones' => $this->evidence($data['recentMilestones'], 'milestones'),
                'documents' => $this->evidence($data['recentDocuments'], 'documents'),
            ],
        });
    }

    /**
     * Everything the review form needs: areas, criteria, sections, staff and default term.
     */
    public function form()
    {
        $nursery = $this->nursery();
        $month = (int) now()->format('n');

        return ApiResponse::success([
            'assessment_statuses' => ChildProgressReview::ASSESSMENT_STATUSES,
            'termly_areas' => collect(ChildProgressReview::TERMLY_AREAS)->map(fn ($area, $key) => [
                'key' => $key,
                'number' => $area['number'],
                'label' => $area['label'],
                'criteria' => collect($area['criteria'])->map(fn ($label, $criterion) => ['key' => $criterion, 'label' => $label])->values(),
            ])->values(),
            'twenty_seven_sections' => collect(ChildProgressReview::TWENTY_SEVEN_SECTIONS)->map(fn ($section, $key) => [
                'key' => $key,
                'number' => $section['number'],
                'label' => $section['label'],
                'hint' => $section['hint'],
                'parent_voice' => $section['parent_voice'],
            ])->values(),
            'statuses' => ['draft' => 'Draft', 'completed' => 'Completed', 'shared_with_parent' => 'Shared with parent'],
            'staff' => User::where('nursery_id', $nursery->id)->where('role', 'staff')->orderBy('name')->get(['id', 'name']),
            'default_term' => ($month <= 4 ? 'Spring' : ($month <= 8 ? 'Summer' : 'Autumn')) . ' Term ' . now()->format('Y'),
        ]);
    }

    /**
     * Query: type (termly | 27_month), child_id.
     */
    public function reviews(Request $request)
    {
        $request->validate(['type' => ['nullable', 'in:termly,27_month'], 'child_id' => ['nullable', 'integer']]);

        $reviews = ChildProgressReview::query()
            ->where('nursery_id', $this->nursery()->id)
            ->where('review_type', $request->input('type', 'termly'))
            ->when($request->input('child_id'), fn ($query, $childId) => $query->where('child_id', $childId))
            ->with(['child.room', 'reviewer:id,name', 'keyPerson:id,name'])
            ->latest('review_date')
            ->latest()
            ->get();

        return ApiResponse::list($reviews->map(fn (ChildProgressReview $review) => $this->reviewSummary($review)));
    }

    public function show(ChildProgressReview $review)
    {
        $this->ensureReview($review);

        return ApiResponse::success($this->reviewDetail($review->load(['child.room', 'reviewer:id,name', 'keyPerson:id,name'])));
    }

    public function store(Request $request)
    {
        $nurseryId = $this->nursery()->id;
        $lastId = (int) ChildProgressReview::where('nursery_id', $nurseryId)->max('id');
        $this->forwarder()->call(ChildProgressReviewController::class, 'store', $this->input($request), $request->allFiles());

        $review = ChildProgressReview::where('nursery_id', $nurseryId)->where('id', '>', $lastId)->latest('id')->firstOrFail();

        return ApiResponse::created($this->reviewDetail($review->load(['child.room', 'reviewer:id,name', 'keyPerson:id,name'])), $review->status === 'draft' ? 'Review draft saved.' : 'Progress review completed.');
    }

    public function update(Request $request, ChildProgressReview $review)
    {
        $this->ensureReview($review);
        $input = $this->input($request) + ['child_id' => $review->child_id, 'review_type' => $review->review_type];
        $this->forwarder()->call(ChildProgressReviewController::class, 'update', $input, $request->allFiles(), [$review], [], 'PUT');
        $review = $review->fresh(['child.room', 'reviewer:id,name', 'keyPerson:id,name']);

        return ApiResponse::success($this->reviewDetail($review), $review->status === 'draft' ? 'Review draft updated.' : 'Progress review completed.');
    }

    public function destroy(ChildProgressReview $review)
    {
        $this->ensureReview($review);
        $this->forwarder()->call(ChildProgressReviewController::class, 'destroy', [], [], [$review], [], 'DELETE');

        return ApiResponse::success(null, 'Progress review removed.');
    }

    /** The form fields the website posts (JSON objects arrive as arrays, as in a form). */
    private function input(Request $request): array
    {
        return $request->only([
            'child_id', 'review_type', 'term', 'key_person_id', 'review_date', 'next_review_due',
            'provided_to_parent_on', 'status', 'assessment_data', 'review_data', 'summary', 'strengths',
            'development_needs', 'parent_comments', 'remove_photo',
        ]);
    }

    private function reviewSummary(ChildProgressReview $review): array
    {
        return [
            'id' => $review->id,
            'review_type' => $review->review_type,
            'term' => $review->term,
            'status' => $review->status,
            'status_label' => ucfirst(str_replace('_', ' ', (string) $review->status)),
            'review_date' => optional($review->review_date)->toDateString(),
            'next_review_due' => optional($review->next_review_due)->toDateString(),
            'completion' => $review->assessmentCompletion(),
            'child' => $review->relationLoaded('child') && $review->child ? $this->child($review->child) : ['id' => $review->child_id],
            'reviewer' => $review->relationLoaded('reviewer') && $review->reviewer ? ['id' => $review->reviewer->id, 'name' => $review->reviewer->name] : null,
            'key_person' => $review->relationLoaded('keyPerson') && $review->keyPerson ? ['id' => $review->keyPerson->id, 'name' => $review->keyPerson->name] : null,
        ];
    }

    private function reviewDetail(ChildProgressReview $review): array
    {
        return $this->reviewSummary($review) + [
            'key_person_id' => $review->key_person_id,
            'provided_to_parent_on' => optional($review->provided_to_parent_on)->toDateString(),
            'assessment_data' => $review->assessment_data ?? (object) [],
            'review_data' => $review->review_data ?? (object) [],
            'summary' => $review->summary,
            'strengths' => $review->strengths,
            'development_needs' => $review->development_needs,
            'parent_comments' => $review->parent_comments,
            'photo_url' => PublicFile::url($review->photo_path),
        ];
    }

    private function child(Child $child): array
    {
        return [
            'id' => $child->id,
            'name' => $child->name,
            'room' => $child->relationLoaded('room') && $child->room ? ['id' => $child->room->id, 'name' => $child->room->name] : null,
            'date_of_birth' => optional($child->date_of_birth)->toDateString(),
        ];
    }

    /** Recent observations / milestones / documents, linked to their log module in the app. */
    private function evidence(Collection $records, string $module): array
    {
        return $records->map(fn ($record) => [
            'id' => $record->id,
            'module' => $module,
            'title' => match ($module) {
                'observations' => Str::limit((string) $record->description, 120) ?: 'Observation',
                'milestones' => Str::headline((string) $record->milestone_type) ?: 'Milestone',
                default => $record->title ?: 'Document',
            },
            'note' => $module === 'milestones' ? $record->note : $record->notes,
            'in_portfolio' => (bool) ($record->add_to_portfolio ?? false),
            'recorded_at' => optional($record->recorded_at ?? $record->created_at)->toIso8601String(),
            'children' => $record->children->map(fn ($child) => ['id' => $child->id, 'name' => $child->name])->values(),
            'room' => $record->room ? ['id' => $record->room->id, 'name' => $record->room->name] : null,
            'user' => $record->user ? ['id' => $record->user->id, 'name' => $record->user->name] : null,
        ])->values()->all();
    }

    private function tone(string $badgeClass): string
    {
        return match (true) {
            str_contains($badgeClass, 'success') => 'green',
            str_contains($badgeClass, 'danger') => 'red',
            str_contains($badgeClass, 'warning') => 'amber',
            str_contains($badgeClass, 'info') => 'blue',
            default => 'slate',
        };
    }

    private function ensureReview(ChildProgressReview $review): void
    {
        abort_unless((int) $review->nursery_id === $this->nursery()->id, 404);
    }
}
