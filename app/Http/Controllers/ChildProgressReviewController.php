<?php

namespace App\Http\Controllers;

use App\Support\Uploads;
use App\Support\HandlesUploads;
use App\Models\Child;
use App\Models\ChildProgressReview;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChildProgressReviewController extends Controller
{
    use HandlesUploads;

    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function create(Request $request)
    {
        $nursery = $this->nursery();
        $type = in_array($request->query('type'), ['termly', '27_month'], true) ? $request->query('type') : 'termly';
        $children = $this->children($nursery->id);
        $child = $children->firstWhere('id', (int) $request->integer('child_id'));

        return view('tracking.review_form', $this->formData($nursery, $children, $child, null, $type));
    }

    public function store(Request $request)
    {
        $nursery = $this->nursery();
        $validated = $this->validated($request, $nursery->id);
        $photoPath = $this->storePhoto($request, null, $nursery->id);
        $review = ChildProgressReview::create(array_merge($validated, [
            'nursery_id' => $nursery->id,
            'reviewer_id' => Auth::id(),
            'photo_path' => $photoPath,
        ]));

        if ($request->input('after_save') === 'print') {
            return $this->savedThenPrint($review);
        }

        return redirect()->route($review->review_type === '27_month' ? 'tracking.27-month-check' : 'tracking.termly-tracking')->with('status', $review->status === 'draft' ? 'Review draft saved.' : 'Progress review completed.');
    }

    public function edit(ChildProgressReview $review)
    {
        $nursery = $this->nursery();
        $this->authorizeReview($review, $nursery->id);
        $children = $this->children($nursery->id);

        return view('tracking.review_form', $this->formData($nursery, $children, $review->child, $review, $review->review_type));
    }

    public function update(Request $request, ChildProgressReview $review)
    {
        $nursery = $this->nursery();
        $this->authorizeReview($review, $nursery->id);
        $validated = $this->validated($request, $nursery->id);
        $validated['child_id'] = $review->child_id;
        $photoPath = $this->storePhoto($request, $review, $nursery->id);
        $review->update(array_merge($validated, ['photo_path' => $photoPath]));

        if ($request->input('after_save') === 'print') {
            return $this->savedThenPrint($review);
        }

        return redirect()->route($review->review_type === '27_month' ? 'tracking.27-month-check' : 'tracking.termly-tracking')->with('status', $review->status === 'draft' ? 'Review draft updated.' : 'Progress review completed.');
    }

    public function destroy(ChildProgressReview $review)
    {
        $nursery = $this->nursery();
        $this->authorizeReview($review, $nursery->id);
        $route = $review->review_type === '27_month' ? 'tracking.27-month-check' : 'tracking.termly-tracking';
        $this->deletePhoto($review->photo_path);
        $review->delete();

        return redirect()->route($route)->with('status', 'Progress review removed.');
    }

    /**
     * "Save & Print PDF": open the saved review again and start the PDF download there.
     */
    private function savedThenPrint(ChildProgressReview $review)
    {
        return redirect()->route('tracking.reviews.edit', $review)
            ->with('status', 'Review saved. Your PDF is downloading.')
            ->with('print_review_url', route('tracking.reviews.download', $review));
    }

    public function download(ChildProgressReview $review)
    {
        $nursery = $this->nursery();
        $this->authorizeReview($review, $nursery->id);
        $review->load(['child.room', 'reviewer', 'keyPerson']);
        $view = $review->review_type === '27_month' ? 'pdf.twenty_seven_month_review' : 'pdf.termly_progress_review';

        return Pdf::loadView($view, [
            'nursery' => $nursery,
            'review' => $review,
            'termlyAreas' => ChildProgressReview::TERMLY_AREAS,
            'assessmentStatuses' => ChildProgressReview::ASSESSMENT_STATUSES,
            'twentySevenSections' => ChildProgressReview::TWENTY_SEVEN_SECTIONS,
        ])->setPaper('a4', 'portrait')
            ->download((Str::slug($review->child->name) ?: 'child') . '-' . Str::slug($review->review_type) . '-review.pdf');
    }

    public function history(Request $request)
    {
        $nursery = $this->nursery();
        $type = in_array($request->query('type'), ['termly', '27_month'], true) ? $request->query('type') : 'termly';
        $children = $this->children($nursery->id);
        $selectedChildId = $request->integer('child_id') ?: null;
        if ($selectedChildId && !$children->contains('id', $selectedChildId)) abort(422, 'Please choose a valid child.');
        $reviews = ChildProgressReview::query()
            ->where('nursery_id', $nursery->id)->where('review_type', $type)
            ->when($selectedChildId, fn ($query) => $query->where('child_id', $selectedChildId))
            ->with(['child.room', 'reviewer:id,name', 'keyPerson:id,name'])
            ->latest('review_date')->latest()->get();

        return view('tracking.review_history', compact('nursery', 'type', 'children', 'selectedChildId', 'reviews'));
    }

    private function validated(Request $request, int $nurseryId): array
    {
        $validated = $request->validate([
            'child_id' => ['required', 'integer'],
            'review_type' => ['required', Rule::in(['termly', '27_month'])],
            'term' => ['nullable', 'required_if:review_type,termly', 'string', 'max:100'],
            'key_person_id' => ['nullable', 'integer'],
            'review_date' => ['required', 'date'],
            'next_review_due' => ['nullable', 'date', 'after_or_equal:review_date'],
            'provided_to_parent_on' => ['nullable', 'date', 'after_or_equal:review_date'],
            'status' => ['required', Rule::in(['draft', 'completed', 'shared_with_parent'])],
            'assessment_data' => ['nullable', 'array'],
            'assessment_data.*' => ['nullable', 'array'],
            'assessment_data.*.*' => ['nullable', 'string', 'max:5000'],
            'review_data' => ['nullable', 'array'],
            'review_data.*' => ['nullable', 'array'],
            'review_data.*.*' => ['nullable', 'string', 'max:10000'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'strengths' => ['nullable', 'string', 'max:5000'],
            'development_needs' => ['nullable', 'string', 'max:5000'],
            'parent_comments' => ['nullable', 'string', 'max:5000'],
            'review_photo' => ['nullable', 'image_or_heic', 'max:10240'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);
        abort_unless(Child::where('nursery_id', $nurseryId)->whereKey($validated['child_id'])->exists(), 422, 'Please choose a valid child.');
        if (!empty($validated['key_person_id'])) {
            abort_unless(User::where('nursery_id', $nurseryId)->where('role', 'staff')->whereKey($validated['key_person_id'])->exists(), 422, 'Please choose a valid key person.');
        }

        $validated['assessment_data'] = $this->termlyAssessmentData($validated['assessment_data'] ?? []);
        $validated['review_data'] = $this->twentySevenReviewData($validated['review_data'] ?? []);
        if ($validated['status'] !== 'draft') {
            $validated['review_type'] === 'termly'
                ? $this->requireCompleteTermlyAssessment($validated['assessment_data'])
                : $this->requireCompleteTwentySevenReview($validated['review_data']);
        }
        unset($validated['review_photo'], $validated['remove_photo']);

        return $validated;
    }

    private function termlyAssessmentData(array $input): array
    {
        $output = [];
        foreach (ChildProgressReview::TERMLY_AREAS as $areaKey => $area) {
            foreach ($area['criteria'] as $criterionKey => $label) {
                $value = (string) data_get($input, $areaKey . '.' . $criterionKey, '');
                $output[$areaKey][$criterionKey] = isset(ChildProgressReview::ASSESSMENT_STATUSES[$value]) ? $value : null;
            }
            $output[$areaKey]['notes'] = trim((string) data_get($input, $areaKey . '.notes', ''));
        }
        return $output;
    }

    private function twentySevenReviewData(array $input): array
    {
        $output = [];
        foreach (ChildProgressReview::TWENTY_SEVEN_SECTIONS as $key => $section) {
            $output[$key] = [
                'practitioner' => trim((string) data_get($input, $key . '.practitioner', '')),
                'parent_voice' => trim((string) data_get($input, $key . '.parent_voice', '')),
            ];
        }
        $output['metadata'] = [
            'parent_carer_name' => trim((string) data_get($input, 'metadata.parent_carer_name', '')),
            'setting_actions' => trim((string) data_get($input, 'metadata.setting_actions', '')),
            'parent_actions' => trim((string) data_get($input, 'metadata.parent_actions', '')),
        ];
        return $output;
    }

    private function requireCompleteTermlyAssessment(array $data): void
    {
        foreach (ChildProgressReview::TERMLY_AREAS as $areaKey => $area) {
            foreach ($area['criteria'] as $criterionKey => $label) {
                if (!isset(ChildProgressReview::ASSESSMENT_STATUSES[data_get($data, $areaKey . '.' . $criterionKey)])) {
                    throw ValidationException::withMessages(['assessment_data.' . $areaKey . '.' . $criterionKey => 'Choose Beginning, Developing, or Secure for ' . $label . '.']);
                }
            }
        }
    }

    private function requireCompleteTwentySevenReview(array $data): void
    {
        foreach (ChildProgressReview::TWENTY_SEVEN_SECTIONS as $key => $section) {
            if (blank(data_get($data, $key . '.practitioner'))) {
                throw ValidationException::withMessages(['review_data.' . $key . '.practitioner' => 'Complete the ' . $section['label'] . ' section before marking this review complete.']);
            }
        }
        if (blank(data_get($data, 'metadata.parent_carer_name'))) {
            throw ValidationException::withMessages(['review_data.metadata.parent_carer_name' => 'Enter the parent or carer who contributed to this review.']);
        }
        if (blank(data_get($data, 'metadata.setting_actions')) || blank(data_get($data, 'metadata.parent_actions'))) {
            throw ValidationException::withMessages(['review_data.metadata.setting_actions' => 'Complete both Setting and Parent/Carer agreed actions before marking this review complete.']);
        }
    }

    private function storePhoto(Request $request, ?ChildProgressReview $review, int $nurseryId): ?string
    {
        $path = $review?->photo_path;
        if ($request->boolean('remove_photo')) {
            $this->deletePhoto($path);
            $path = null;
        }
        if ($request->hasFile('review_photo')) {
            $this->deletePhoto($path);
            $path = Uploads::store($request->file('review_photo'), 'progress-reviews/' . $nurseryId);
        }
        return $path;
    }

    private function deletePhoto(?string $path): void
    {
        $this->deleteUpload($path);
    }

    private function formData($nursery, $children, $child, $review, string $type): array
    {
        return [
            'nursery' => $nursery, 'children' => $children, 'child' => $child, 'review' => $review, 'type' => $type,
            'staff' => User::where('nursery_id', $nursery->id)->where('role', 'staff')->orderBy('name')->get(),
            'termlyAreas' => ChildProgressReview::TERMLY_AREAS,
            'assessmentStatuses' => ChildProgressReview::ASSESSMENT_STATUSES,
            'twentySevenSections' => ChildProgressReview::TWENTY_SEVEN_SECTIONS,
            'defaultTerm' => $this->defaultTerm(),
        ];
    }

    private function children(int $nurseryId)
    {
        return Child::where('nursery_id', $nurseryId)->with('room:id,name')->orderBy('name')->get();
    }

    private function defaultTerm(): string
    {
        $month = (int) now()->format('n');
        $term = $month <= 4 ? 'Spring' : ($month <= 8 ? 'Summer' : 'Autumn');
        return $term . ' Term ' . now()->format('Y');
    }

    private function nursery()
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);
        return $nursery;
    }

    private function authorizeReview(ChildProgressReview $review, int $nurseryId): void
    {
        abort_unless((int) $review->nursery_id === $nurseryId, 403);
    }
}
