<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\IncidentReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ComplianceIncidentFormController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Request $request)
    {
        $nursery = $this->resolveNursery();
        $query = IncidentReport::where('nursery_id', $nursery->id)
            ->whereNotNull('form_status')
            ->whereIn('record_type', ['accident', 'incident', 'existing_injury'])
            ->with(['children:id,name', 'user:id,name'])
            ->latest('recorded_at')->latest('id');

        if ($request->filled('record_type')) {
            $query->where('record_type', $request->get('record_type'));
        }

        return view('compliance.incidents.index', [
            'incidents' => $query->paginate(20)->withQueryString(),
            'recordType' => $request->get('record_type'),
        ]);
    }

    public function create()
    {
        $nursery = $this->resolveNursery();
        return view('compliance.incidents.create', [
            'incident' => new IncidentReport(['record_type' => 'accident', 'form_status' => 'draft']),
            'children' => Child::where('nursery_id', $nursery->id)->orderBy('name')->get(['id', 'name']),
            'selectedChildId' => null,
        ]);
    }

    public function store(Request $request)
    {
        $nursery = $this->resolveNursery();
        $validated = $this->validateForm($request, $nursery->id);
        $child = Child::where('nursery_id', $nursery->id)->findOrFail($validated['child_id']);

        $incident = IncidentReport::create($this->payload($request, $validated, $nursery->id));
        $incident->children()->sync([$child->id]);

        return redirect()->route('compliance.incidents.edit', $incident)->with('status', $incident->form_status === 'completed' ? 'Injury form completed.' : 'Draft saved.');
    }

    public function edit(IncidentReport $incident)
    {
        $nursery = $this->authorizeIncident($incident);
        $incident->load('children');
        return view('compliance.incidents.edit', [
            'incident' => $incident,
            'children' => Child::where('nursery_id', $nursery->id)->orderBy('name')->get(['id', 'name']),
            'selectedChildId' => $incident->children->first()?->id,
        ]);
    }

    public function update(Request $request, IncidentReport $incident)
    {
        $nursery = $this->authorizeIncident($incident);
        $validated = $this->validateForm($request, $nursery->id);
        $child = Child::where('nursery_id', $nursery->id)->findOrFail($validated['child_id']);

        $incident->update($this->payload($request, $validated, $nursery->id, false));
        $incident->children()->sync([$child->id]);

        return back()->with('status', $incident->form_status === 'completed' ? 'Injury form completed.' : 'Draft saved.');
    }

    public function download(IncidentReport $incident)
    {
        $nursery = $this->authorizeIncident($incident);
        $incident->load(['children', 'user']);
        $pdf = Pdf::loadView('pdf.compliance_incident_form', compact('incident', 'nursery'))->setPaper('a4');

        return $pdf->download($incident->record_type . '-form-' . $incident->id . '.pdf');
    }

    private function validateForm(Request $request, int $nurseryId): array
    {
        $complete = $request->input('form_status') === 'completed';
        $required = $complete ? 'required' : 'nullable';

        return $request->validate([
            'child_id' => ['required', 'integer', 'exists:children,id'],
            'record_type' => ['required', 'in:accident,incident,existing_injury'],
            'recorded_at' => [$required, 'date'],
            'place_occurred' => [$required, 'string', 'max:255'],
            'how_occurred' => [$required, 'string', 'max:5000'],
            'injury_description' => [$required, 'string', 'max:5000'],
            'form_actions_taken' => [$required, 'string', 'max:5000'],
            'witness_signature' => [$required, 'string', 'max:255'],
            'parents_notified_at' => [$required, 'date'],
            'parent_signature' => [$required, 'string', 'max:255'],
            'practitioner_signature' => [$required, 'string', 'max:255'],
            'body_front_notes' => ['nullable', 'string', 'max:2000'],
            'body_back_notes' => ['nullable', 'string', 'max:2000'],
            'form_status' => ['required', 'in:draft,completed'],
        ], [], [
            'recorded_at' => 'date and time of injury',
            'form_actions_taken' => 'actions taken and by who',
            'witness_signature' => 'witness name and signature',
            'parents_notified_at' => 'time parents/carers were notified',
            'parent_signature' => 'parent/carer name and signature',
            'practitioner_signature' => 'childminder/practitioner name and signature',
        ]);
    }

    private function payload(Request $request, array $validated, int $nurseryId, bool $creating = true): array
    {
        $typeLabel = str($validated['record_type'])->replace('_', ' ')->title();
        $data = [
            'nursery_id' => $nurseryId,
            'recorded_at' => $validated['recorded_at'] ?? null,
            'record_type' => $validated['record_type'],
            'title' => $typeLabel . ' - ' . ($validated['place_occurred'] ?? 'draft'),
            'notes' => $validated['injury_description'] ?? null,
            'place_occurred' => $validated['place_occurred'] ?? null,
            'how_occurred' => $validated['how_occurred'] ?? null,
            'injury_description' => $validated['injury_description'] ?? null,
            'form_actions_taken' => $validated['form_actions_taken'] ?? null,
            'witness_signature' => $validated['witness_signature'] ?? null,
            'parents_notified_at' => $validated['parents_notified_at'] ?? null,
            'parent_signature' => $validated['parent_signature'] ?? null,
            'practitioner_signature' => $validated['practitioner_signature'] ?? null,
            'body_front_notes' => $validated['body_front_notes'] ?? null,
            'body_back_notes' => $validated['body_back_notes'] ?? null,
            'form_status' => $validated['form_status'],
            'staff_only' => true,
        ];
        if ($creating) {
            $data['user_id'] = Auth::id();
        }
        return $data;
    }

    private function authorizeIncident(IncidentReport $incident)
    {
        $nursery = $this->resolveNursery();
        abort_unless((int) $incident->nursery_id === (int) $nursery->id, 403);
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
