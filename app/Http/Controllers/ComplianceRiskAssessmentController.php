<?php

namespace App\Http\Controllers;

use App\Models\ComplianceRiskAssessment;
use App\Models\RiskAssessmentItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ComplianceRiskAssessmentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Request $request)
    {
        $nursery = $this->resolveNursery();
        $frequency = $request->get('frequency');
        $query = ComplianceRiskAssessment::where('nursery_id', $nursery->id)->with('completedBy')->latest('assessed_on')->latest('id');
        if (in_array($frequency, ['daily', 'weekly', 'monthly', 'annual', 'additional'], true)) {
            $query->where('frequency', $frequency);
        }

        return view('compliance.risk_assessments.index', [
            'assessments' => $query->paginate(20)->withQueryString(),
            'templates' => config('compliance_risk_templates.recurring'),
            'additionalGroups' => config('compliance_risk_templates.additional'),
            'selectedFrequency' => $frequency,
            'ownItemsCount' => RiskAssessmentItem::where('nursery_id', $nursery->id)->where('is_active', true)->count(),
        ]);
    }

    public function create(Request $request)
    {
        $this->resolveNursery();
        $frequency = $request->get('frequency', 'daily');
        abort_unless(in_array($frequency, ['daily', 'weekly', 'monthly', 'annual', 'additional'], true), 404);

        return view('compliance.risk_assessments.create', [
            'frequency' => $frequency,
            'template' => config("compliance_risk_templates.recurring.{$frequency}"),
            'additionalGroups' => config('compliance_risk_templates.additional'),
        ]);
    }

    public function store(Request $request)
    {
        $nursery = $this->resolveNursery();
        $frequencies = ['daily', 'weekly', 'monthly', 'annual', 'additional'];
        $validated = $request->validate([
            'frequency' => ['required', Rule::in($frequencies)],
            'assessed_on' => ['required', 'date'],
            'additional_type' => ['nullable', 'string', 'max:100'],
            'context' => ['nullable', 'string', 'max:255'],
        ]);

        // Tapping "Start assessment" twice on the same day reopens that day's unfinished
        // checklist instead of creating a second copy.
        $existing = self::reusableDraft($nursery->id, $validated);
        if ($existing) {
            return redirect()->route('compliance.risk-assessments.edit', $existing)
                ->with('status', 'Carry on with ' . $existing->title . ' for ' . $existing->assessed_on->format('d/m/Y') . '. Tick each item, then press Complete assessment.');
        }

        [$templateKey, $title, $categories] = $this->templateFor($validated['frequency'], $validated['additional_type'] ?? null);

        // The nursery's own checklist items (Settings → Customize Risk Assessment) are
        // part of every daily assessment, ahead of the standard checks.
        if ($validated['frequency'] === 'daily') {
            $ownItems = RiskAssessmentItem::where('nursery_id', $nursery->id)->where('is_active', true)
                ->orderBy('sort_order')->orderBy('id')->pluck('title')->filter()->values()->all();
            if ($ownItems) {
                $categories = [self::OWN_ITEMS_CATEGORY => $ownItems] + $categories;
            }
        }

        $assessment = DB::transaction(function () use ($nursery, $validated, $templateKey, $title, $categories) {
            $assessment = ComplianceRiskAssessment::create([
                'nursery_id' => $nursery->id,
                'frequency' => $validated['frequency'],
                'template_key' => $templateKey,
                'title' => $title,
                'context' => $validated['context'] ?? null,
                'assessed_on' => $validated['assessed_on'],
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
            $order = 0;
            foreach ($categories as $category => $items) {
                foreach ($items as $item) {
                    $assessment->items()->create(['category' => $category, 'checklist_item' => $item, 'sort_order' => ++$order]);
                }
            }
            return $assessment;
        });

        return redirect()->route('compliance.risk-assessments.edit', $assessment)
            ->with('status', $assessment->title . ' for ' . $assessment->assessed_on->format('d/m/Y') . ' is ready. Tick each item, then press Complete assessment.');
    }

    /** Heading of the nursery's own checklist items inside a daily assessment. */
    public const OWN_ITEMS_CATEGORY = 'Nursery checks';

    /** An unfinished assessment of the same kind, date and context, if one was already started. */
    public static function reusableDraft(int $nurseryId, array $input): ?ComplianceRiskAssessment
    {
        if (($input['frequency'] ?? null) === 'additional' || empty($input['assessed_on'])) {
            return null;
        }

        $context = trim((string) ($input['context'] ?? ''));

        return ComplianceRiskAssessment::where('nursery_id', $nurseryId)
            ->where('frequency', $input['frequency'])
            ->whereDate('assessed_on', $input['assessed_on'])
            ->where('status', 'draft')
            ->where(fn ($query) => $context === ''
                ? $query->whereNull('context')->orWhere('context', '')
                : $query->where('context', $context))
            ->latest('id')
            ->first();
    }

    public function edit(ComplianceRiskAssessment $assessment)
    {
        $this->authorizeAssessment($assessment);
        $assessment->load('items');
        return view('compliance.risk_assessments.edit', compact('assessment'));
    }

    public function update(Request $request, ComplianceRiskAssessment $assessment)
    {
        $this->authorizeAssessment($assessment);
        $validated = $request->validate([
            'status' => ['required', 'in:draft,completed'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array'],
            'items.*.checked' => ['nullable', 'boolean'],
            'items.*.action_taken' => ['nullable', 'string', 'max:5000'],
        ]);

        $items = $assessment->items()->get();
        if ($validated['status'] === 'completed') {
            foreach ($items as $item) {
                if (!$request->boolean("items.{$item->id}.checked")) {
                    return back()->withErrors(['status' => 'Tick every checklist item before marking the assessment completed.'])->withInput();
                }
            }
        }

        DB::transaction(function () use ($request, $assessment, $items, $validated) {
            foreach ($items as $item) {
                $checked = $request->boolean("items.{$item->id}.checked");
                $item->update([
                    'checked' => $checked,
                    'action_taken' => data_get($validated, "items.{$item->id}.action_taken"),
                    'completed_by' => $checked ? Auth::id() : null,
                    'completed_at' => $checked ? now() : null,
                ]);
            }
            $completed = $validated['status'] === 'completed';
            $assessment->update([
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'completed_by' => $completed ? Auth::id() : null,
                'completed_at' => $completed ? now() : null,
            ]);
        });

        return redirect()->route('compliance.risk-assessments.edit', $assessment)->with('status', $validated['status'] === 'completed' ? 'Assessment completed.' : 'Draft saved.');
    }

    public function download(ComplianceRiskAssessment $assessment)
    {
        $nursery = $this->authorizeAssessment($assessment);
        $assessment->load(['items', 'completedBy']);
        $pdf = Pdf::loadView('pdf.compliance_risk_assessment', compact('assessment', 'nursery'))->setPaper('a4');
        return $pdf->download($assessment->template_key . '-' . $assessment->assessed_on->toDateString() . '.pdf');
    }

    private function templateFor(string $frequency, ?string $additionalType): array
    {
        if ($frequency !== 'additional') {
            $template = config("compliance_risk_templates.recurring.{$frequency}");
            abort_unless($template, 422);
            return [$frequency, $template['title'], $template['categories']];
        }

        $types = [];
        $groupLabel = null;
        foreach (config('compliance_risk_templates.additional') as $group) {
            if (isset($group['types'][$additionalType])) {
                $types = $group['types'];
                $groupLabel = $group['label'];
                break;
            }
        }
        abort_unless($groupLabel && isset($types[$additionalType]), 422);
        $label = $types[$additionalType];
        return [$additionalType, $label . ' Risk Assessment', [$groupLabel => config('compliance_risk_templates.additional_items')]];
    }

    private function authorizeAssessment(ComplianceRiskAssessment $assessment)
    {
        $nursery = $this->resolveNursery();
        abort_unless((int) $assessment->nursery_id === (int) $nursery->id, 403);
        return $nursery;
    }

    private function resolveNursery()
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->ownedNursery ?? $user->nursery;
        abort_unless($nursery, 403);
        return $nursery;
    }
}
