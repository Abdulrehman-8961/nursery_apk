<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Outing;
use App\Models\RiskAssessmentItem;
use App\Models\Room;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OutingController extends Controller
{
    public const CHECKLIST = [
        'parent_permission' => 'Parent permissions checked',
        'register_taken' => 'Outing register prepared',
        'emergency_contacts' => 'Emergency contacts available',
        'first_aid_kit' => 'First-aid kit packed',
        'medication' => 'Required medication packed',
        'risk_assessment' => 'Risk assessment completed',
        'headcounts' => 'Headcount points agreed',
    ];

    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    /** One list of outings; Register, Cards, Risk and Checklist are tabs inside each outing. */
    public function index()
    {
        $nursery = $this->nursery();
        $outings = $this->outingQuery($nursery->id)->get();

        return view('outings.index', ['nursery' => $nursery, 'outings' => $outings, 'checklistLabels' => self::CHECKLIST]);
    }

    public function create()
    {
        $nursery = $this->nursery();
        return view('outings.form', array_merge($this->formData($nursery->id), ['nursery' => $nursery, 'outing' => null]));
    }

    public function store(Request $request)
    {
        $nursery = $this->nursery();
        [$data, $children] = $this->validated($request, $nursery->id);
        $outing = Outing::create(array_merge($data, ['nursery_id' => $nursery->id]));
        $outing->children()->sync($children);
        return redirect()->route('outings.edit', [$outing, 'tab' => $request->input('tab')])->with('status', 'Outing saved and added to Calendar.');
    }

    public function edit(Outing $outing)
    {
        $nursery = $this->nursery();
        $this->authorizeOuting($outing, $nursery->id);
        $outing->load('children:id,name');
        return view('outings.form', array_merge($this->formData($nursery->id), ['nursery' => $nursery, 'outing' => $outing]));
    }

    public function update(Request $request, Outing $outing)
    {
        $nursery = $this->nursery();
        $this->authorizeOuting($outing, $nursery->id);
        [$data, $children] = $this->validated($request, $nursery->id);
        $outing->update($data);
        $outing->children()->sync($children);
        return redirect()->route('outings.edit', [$outing, 'tab' => $request->input('tab')])->with('status', 'Outing updated.');
    }

    public function destroy(Outing $outing)
    {
        $nursery = $this->nursery();
        $this->authorizeOuting($outing, $nursery->id);
        $outing->delete();
        return redirect()->route('outings.index')->with('status', 'Outing removed.');
    }

    public function downloadRegister(Outing $outing)
    {
        $nursery = $this->nursery();
        $this->authorizeOuting($outing, $nursery->id);
        $outing->load(['children.room', 'children.doctors', 'staffInCharge', 'riskAssessmentItem']);
        return Pdf::loadView('pdf.outing_register', compact('nursery', 'outing'))->setPaper('a4', 'landscape')->download('outing-register-' . $outing->id . '.pdf');
    }

    public function downloadCard(Outing $outing)
    {
        $nursery = $this->nursery();
        $this->authorizeOuting($outing, $nursery->id);
        $outing->load(['children.room', 'children.doctors', 'staffInCharge', 'riskAssessmentItem']);
        return Pdf::loadView('pdf.outing_card', ['nursery' => $nursery, 'outing' => $outing, 'checklistLabels' => self::CHECKLIST])->setPaper('a4', 'portrait')->download('outing-card-' . $outing->id . '.pdf');
    }

    private function outingQuery(int $nurseryId)
    {
        return Outing::query()->where('nursery_id', $nurseryId)->with([
            'children:id,name,parent_address,parent_phone,emergency_contact_phone,date_of_birth,doctor_name,consent_permissions',
            'children.doctors:id,child_id,name',
            'staffInCharge:id,name',
            'riskAssessmentItem:id,title',
        ])->orderByDesc('outing_date')->orderByDesc('id');
    }

    private function formData(int $nurseryId): array
    {
        return [
            'children' => Child::query()->where('nursery_id', $nurseryId)->with(['room:id,name', 'doctors:id,child_id,name'])->orderBy('name')->get(),
            'staff' => User::query()->where('nursery_id', $nurseryId)->where('role', 'staff')->orderBy('name')->get(),
            'riskItems' => $this->outingRiskItemsQuery($nurseryId)->orderBy('title')->get(),
            'checklistLabels' => self::CHECKLIST,
        ];
    }

    private function validated(Request $request, int $nurseryId): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'], 'outing_date' => ['required', 'date'],
            'departure_time' => ['nullable', 'date_format:H:i'], 'return_time' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:255'], 'staff_in_charge_id' => ['nullable', 'integer'],
            'risk_assessment_item_id' => ['nullable', 'integer'], 'phone' => ['nullable', 'string', 'max:100'],
            'emergency_contact' => ['nullable', 'string', 'max:255'], 'status' => ['required', Rule::in(['planned', 'in_progress', 'completed', 'cancelled'])],
            'notes' => ['nullable', 'string', 'max:5000'], 'children' => ['nullable', 'array'], 'children.*' => ['integer'],
            'card_details' => ['nullable', 'array'], 'card_details.*' => ['nullable', 'string', 'max:2000'],
            'checklist' => ['nullable', 'array'], 'checklist.*' => ['nullable', 'boolean'],
        ]);
        if (!empty($validated['staff_in_charge_id'])) abort_unless(User::where('nursery_id', $nurseryId)->where('role', 'staff')->whereKey($validated['staff_in_charge_id'])->exists(), 422, 'Invalid staff member.');
        if (!empty($validated['risk_assessment_item_id'])) abort_unless(RiskAssessmentItem::where('nursery_id', $nurseryId)->whereKey($validated['risk_assessment_item_id'])->exists(), 422, 'Invalid risk assessment.');
        $childIds = Child::where('nursery_id', $nurseryId)->whereIn('id', $validated['children'] ?? [])->pluck('id')->all();
        abort_unless(count($childIds) === count(array_unique($validated['children'] ?? [])), 422, 'Invalid child selection.');
        $checklist = collect(self::CHECKLIST)->mapWithKeys(fn ($label, $key) => [$key => (bool) data_get($validated, 'checklist.' . $key, false)])->all();
        $data = collect($validated)->except('children')->all();
        $data['checklist'] = $checklist;
        $data['card_details'] = collect($validated['card_details'] ?? [])->map(fn ($value) => trim((string) $value))->all();
        return [$data, $childIds];
    }

    private function outingRiskItemsQuery(int $nurseryId)
    {
        return RiskAssessmentItem::query()->where('nursery_id', $nurseryId)->where('is_active', true)->where(function ($query) {
            $query->where('title', 'like', '%outing%')->orWhere('title', 'like', '%trip%')->orWhere('title', 'like', '%walk%')->orWhere('area', 'like', '%outing%')->orWhere('area', 'like', '%trip%')->orWhere('area', 'like', '%walk%');
        });
    }

    private function nursery()
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);
        return $nursery;
    }

    private function authorizeOuting(Outing $outing, int $nurseryId): void { abort_unless((int) $outing->nursery_id === $nurseryId, 403); }
}
