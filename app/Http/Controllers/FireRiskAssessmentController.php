<?php

namespace App\Http\Controllers;

use App\Models\FireRiskAssessment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FireRiskAssessmentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index()
    {
        $nursery = $this->nursery();
        $assessments = FireRiskAssessment::query()
            ->where('nursery_id', $nursery->id)
            ->with('completer:id,name')
            ->latest('assessment_date')
            ->latest('id')
            ->paginate(20);

        return view('fire_safety.risk_assessments.index', compact('nursery', 'assessments'));
    }

    public function create()
    {
        $nursery = $this->nursery();
        $templateItems = collect(config('fire_safety.risk_items'))->map(function (array $item) {
            return [
                'hazard' => $item['hazard'],
                'risk' => $item['risk'],
                'control_measure' => $item['control'],
                'review_date' => null,
            ];
        })->all();

        return view('fire_safety.risk_assessments.create', compact('nursery', 'templateItems'));
    }

    public function store(Request $request)
    {
        $nursery = $this->nursery();
        $validated = $this->validatedAssessment($request);

        $assessment = DB::transaction(function () use ($nursery, $validated) {
            $assessment = FireRiskAssessment::create([
                'nursery_id' => $nursery->id,
                'completed_by' => Auth::id(),
                'title' => $validated['title'],
                'assessment_date' => $validated['assessment_date'],
                'next_review_date' => $validated['next_review_date'] ?? null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);
            $this->replaceItems($assessment, $validated['items']);

            return $assessment;
        });

        return redirect()->route('fire-safety.risk-assessments.show', $assessment)
            ->with('status', 'Fire risk assessment saved.');
    }

    public function show(FireRiskAssessment $assessment)
    {
        $nursery = $this->nursery();
        $this->authorizeAssessment($assessment, $nursery->id);
        $assessment->load(['items', 'completer:id,name']);

        return view('fire_safety.risk_assessments.show', compact('nursery', 'assessment'));
    }

    public function edit(FireRiskAssessment $assessment)
    {
        $nursery = $this->nursery();
        $this->authorizeAssessment($assessment, $nursery->id);
        $assessment->load('items');

        return view('fire_safety.risk_assessments.edit', compact('nursery', 'assessment'));
    }

    public function update(Request $request, FireRiskAssessment $assessment)
    {
        $nursery = $this->nursery();
        $this->authorizeAssessment($assessment, $nursery->id);
        $validated = $this->validatedAssessment($request);

        DB::transaction(function () use ($assessment, $validated) {
            $assessment->update([
                'completed_by' => Auth::id(),
                'title' => $validated['title'],
                'assessment_date' => $validated['assessment_date'],
                'next_review_date' => $validated['next_review_date'] ?? null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);
            $assessment->items()->delete();
            $this->replaceItems($assessment, $validated['items']);
        });

        return redirect()->route('fire-safety.risk-assessments.show', $assessment)
            ->with('status', 'Fire risk assessment updated.');
    }

    public function download(FireRiskAssessment $assessment)
    {
        $nursery = $this->nursery();
        $this->authorizeAssessment($assessment, $nursery->id);
        $assessment->load(['items', 'completer:id,name']);

        return Pdf::loadView('pdf.fire_risk_assessment', compact('nursery', 'assessment'))
            ->setPaper('a4', 'landscape')
            ->download('fire-risk-assessment-' . $assessment->assessment_date->format('Y-m-d') . '.pdf');
    }

    private function validatedAssessment(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'assessment_date' => ['required', 'date'],
            'next_review_date' => ['nullable', 'date', 'after_or_equal:assessment_date'],
            'status' => ['required', Rule::in(['draft', 'completed'])],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.hazard' => ['required', 'string', 'max:255'],
            'items.*.risk' => ['required', 'string', 'max:5000'],
            'items.*.control_measure' => ['required', 'string', 'max:5000'],
            'items.*.review_date' => ['nullable', 'date'],
        ]);

        if ($validated['status'] === 'completed' && empty($validated['next_review_date'])) {
            throw ValidationException::withMessages([
                'next_review_date' => 'A next review date is required when the assessment is completed.',
            ]);
        }

        return $validated;
    }

    private function replaceItems(FireRiskAssessment $assessment, array $items): void
    {
        foreach (array_values($items) as $position => $item) {
            $assessment->items()->create([
                'position' => $position + 1,
                'hazard' => $item['hazard'],
                'risk' => $item['risk'],
                'control_measure' => $item['control_measure'],
                'review_date' => $item['review_date'] ?? null,
            ]);
        }
    }

    private function nursery()
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);

        return $nursery;
    }

    private function authorizeAssessment(FireRiskAssessment $assessment, int $nurseryId): void
    {
        abort_unless((int) $assessment->nursery_id === $nurseryId, 403);
    }
}
