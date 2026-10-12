<?php

namespace App\Http\Controllers;

use App\Models\FireDrill;
use App\Models\FireEvacuationMapVersion;
use App\Models\FirePlan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FireSafetyController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function drills(Request $request)
    {
        $nursery = $this->nursery();
        $filters = $this->dateFilters($request);
        $drills = $this->drillQuery($nursery->id, $filters)->paginate(20)->withQueryString();
        $openActions = FireDrill::query()
            ->where('nursery_id', $nursery->id)
            ->where('action_status', 'open')
            ->count();
        $currentMap = FireEvacuationMapVersion::query()
            ->where('nursery_id', $nursery->id)
            ->where('is_current', true)
            ->first();

        return view('fire_safety.drills', compact('nursery', 'drills', 'filters', 'openActions', 'currentMap'));
    }

    public function createDrill()
    {
        $nursery = $this->nursery();
        $currentMap = FireEvacuationMapVersion::query()
            ->where('nursery_id', $nursery->id)
            ->where('is_current', true)
            ->first();

        return view('fire_safety.drill_create', compact('nursery', 'currentMap'));
    }

    public function storeDrill(Request $request)
    {
        $nursery = $this->nursery();
        $validated = $this->validatedDrill($request);
        $data = $this->normaliseDrill($validated);
        $data['nursery_id'] = $nursery->id;
        $data['recorded_by'] = Auth::id();
        $data['completed_by_name'] = $data['completed_by_name'] ?: Auth::user()->name;
        $data['action_status'] = $this->needsAction($data) ? 'open' : 'not_required';
        if ($data['action_status'] === 'open' && empty($data['action_due_on'])) {
            $data['action_due_on'] = Carbon::parse($data['drill_date'])->addDays(7)->toDateString();
        }

        $drill = FireDrill::create($data);

        if ($request->input('submit_action') === 'save_print') {
            return redirect()->route('fire-safety.drills.download-one', $drill);
        }

        return redirect()->route('fire-safety.drills.show', $drill)
            ->with('status', $drill->action_status === 'open'
                ? 'Fire drill saved and a follow-up action was opened.'
                : 'Fire drill saved and added to the log.');
    }

    public function showDrill(FireDrill $drill)
    {
        $nursery = $this->nursery();
        $this->authorizeDrill($drill, $nursery->id);
        $drill->load(['recorder:id,name', 'actionCompleter:id,name']);
        $currentMap = FireEvacuationMapVersion::query()
            ->where('nursery_id', $nursery->id)
            ->where('is_current', true)
            ->first();

        return view('fire_safety.drill_show', compact('nursery', 'drill', 'currentMap'));
    }

    public function editDrill(FireDrill $drill)
    {
        $nursery = $this->nursery();
        $this->authorizeDrill($drill, $nursery->id);
        $currentMap = FireEvacuationMapVersion::query()
            ->where('nursery_id', $nursery->id)
            ->where('is_current', true)
            ->first();

        return view('fire_safety.drill_edit', compact('nursery', 'drill', 'currentMap'));
    }

    public function updateDrill(Request $request, FireDrill $drill)
    {
        $nursery = $this->nursery();
        $this->authorizeDrill($drill, $nursery->id);
        $validated = $this->validatedDrill($request, true);
        $data = $this->normaliseDrill($validated);
        $data['completed_by_name'] = $data['completed_by_name'] ?: ($drill->completed_by_name ?: Auth::user()->name);

        if ($this->needsAction($data)) {
            $data['action_status'] = ($validated['action_resolution'] ?? $drill->action_status) === 'resolved'
                ? 'resolved'
                : 'open';
            if (empty($data['action_due_on'])) {
                $data['action_due_on'] = $drill->action_due_on?->toDateString()
                    ?: Carbon::parse($data['drill_date'])->addDays(7)->toDateString();
            }
            if ($data['action_status'] === 'resolved') {
                $data['action_completed_at'] = $drill->action_completed_at ?: now();
                $data['action_completed_by'] = $drill->action_completed_by ?: Auth::id();
            } else {
                $data['action_completed_at'] = null;
                $data['action_completed_by'] = null;
            }
        } else {
            $data['action_status'] = 'not_required';
            $data['action_due_on'] = null;
            $data['action_completed_at'] = null;
            $data['action_completed_by'] = null;
        }

        unset($data['action_resolution']);
        $drill->update($data);

        return redirect()->route('fire-safety.drills.show', $drill)->with('status', 'Fire drill updated.');
    }

    public function destroyDrill(FireDrill $drill)
    {
        $nursery = $this->nursery();
        $this->authorizeDrill($drill, $nursery->id);
        $drill->delete();

        return redirect()->route('fire-safety.drills.index')->with('status', 'Fire drill removed.');
    }

    public function downloadDrill(FireDrill $drill)
    {
        $nursery = $this->nursery();
        $this->authorizeDrill($drill, $nursery->id);
        $drill->load(['recorder:id,name', 'actionCompleter:id,name']);

        return Pdf::loadView('pdf.fire_drill_record', compact('nursery', 'drill'))
            ->setPaper('a4', 'portrait')
            ->download('fire-drill-' . $drill->drill_date->format('Y-m-d') . '.pdf');
    }

    public function downloadDrills(Request $request)
    {
        $nursery = $this->nursery();
        $filters = $this->dateFilters($request);
        $drills = $this->drillQuery($nursery->id, $filters)->get();

        return Pdf::loadView('pdf.fire_drill_log', compact('nursery', 'drills', 'filters'))
            ->setPaper('a4', 'landscape')
            ->download('fire-drill-log.pdf');
    }

    public function plan()
    {
        $nursery = $this->nursery();
        $plan = $this->ensurePlan($nursery->id);
        $currentMap = FireEvacuationMapVersion::query()
            ->where('nursery_id', $nursery->id)
            ->where('is_current', true)
            ->first();
        $referenceImage = config('fire_safety.procedure.reference_image');

        return view('fire_safety.plan', compact('nursery', 'plan', 'currentMap', 'referenceImage'));
    }

    public function updatePlan(Request $request)
    {
        $nursery = $this->nursery();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'assembly_point' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'staff_responsibilities' => ['nullable', 'string', 'max:10000'],
            'risk_notes' => ['nullable', 'string', 'max:10000'],
            'map' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $plan = $this->ensurePlan($nursery->id);
        $upload = $request->file('map');
        unset($validated['map']);
        $plan->update(array_merge($validated, ['updated_by' => Auth::id()]));

        if ($upload) {
            $this->storeLegacyPlanMap($nursery->id, $plan, $upload);
        }

        return back()->with('status', 'Fire and evacuation procedure updated.');
    }

    public function downloadPlan()
    {
        $nursery = $this->nursery();
        $plan = $this->ensurePlan($nursery->id);
        $drills = FireDrill::where('nursery_id', $nursery->id)->latest('drill_date')->limit(12)->get();
        $currentMap = FireEvacuationMapVersion::query()
            ->where('nursery_id', $nursery->id)
            ->where('is_current', true)
            ->first();

        return Pdf::loadView('pdf.fire_plan', compact('nursery', 'plan', 'drills', 'currentMap'))
            ->setPaper('a4', 'portrait')
            ->download('fire-evacuation-plan.pdf');
    }

    private function validatedDrill(Request $request, bool $editing = false): array
    {
        $validated = $request->validate([
            'drill_date' => ['required', 'date'],
            'drill_time' => ['nullable', 'date_format:H:i'],
            'evacuation_seconds' => ['nullable', 'integer', 'min:1', 'max:86400'],
            'staff_count' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'child_count' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'assembly_point' => ['nullable', 'string', 'max:255'],
            'all_children_accounted_for' => ['nullable', 'boolean'],
            'alarm_warning_given' => ['nullable', 'boolean'],
            'exit_route_clear' => ['nullable', 'boolean'],
            'assembly_point_reached' => ['nullable', 'boolean'],
            'had_problems' => ['nullable', 'boolean'],
            'action_needed' => ['nullable', 'string', 'max:5000'],
            'completed_by_name' => ['nullable', 'string', 'max:255'],
            'comments' => ['nullable', 'string', 'max:5000'],
            'details' => ['nullable', 'string', 'max:5000'],
            'outcome' => ['required', Rule::in(['satisfactory', 'action_required', 'completed', 'cancelled'])],
            'next_due_on' => ['nullable', 'date', 'after_or_equal:drill_date'],
            'action_due_on' => ['nullable', 'date', 'after_or_equal:drill_date'],
            'action_resolution' => [$editing ? 'nullable' : 'prohibited', Rule::in(['open', 'resolved'])],
        ]);

        $normalised = $this->normaliseDrill($validated);
        if ($this->needsAction($normalised) && blank($normalised['action_needed'] ?? null)) {
            throw ValidationException::withMessages([
                'action_needed' => 'Describe the action needed whenever a problem or failed check is recorded.',
            ]);
        }

        return $validated;
    }

    private function normaliseDrill(array $validated): array
    {
        foreach (['all_children_accounted_for', 'alarm_warning_given', 'exit_route_clear', 'assembly_point_reached', 'had_problems'] as $field) {
            $validated[$field] = array_key_exists($field, $validated) && $validated[$field] !== null
                ? (bool) $validated[$field]
                : null;
        }
        $validated['staff_count'] = $validated['staff_count'] ?? 0;
        $validated['child_count'] = $validated['child_count'] ?? 0;
        $validated['completed_by_name'] = trim((string) ($validated['completed_by_name'] ?? ''));
        if (($validated['outcome'] ?? null) === 'completed') {
            $validated['outcome'] = 'satisfactory';
        }

        return $validated;
    }

    private function needsAction(array $data): bool
    {
        if (($data['outcome'] ?? null) === 'action_required' || ($data['had_problems'] ?? false)) {
            return true;
        }

        foreach (['all_children_accounted_for', 'alarm_warning_given', 'exit_route_clear', 'assembly_point_reached'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === false) {
                return true;
            }
        }

        return false;
    }

    private function dateFilters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
    }

    private function drillQuery(int $nurseryId, array $filters): Builder
    {
        return FireDrill::query()
            ->where('nursery_id', $nurseryId)
            ->with(['recorder:id,name', 'actionCompleter:id,name'])
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('drill_date', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('drill_date', '<=', $date))
            ->latest('drill_date')
            ->latest('id');
    }

    private function ensurePlan(int $nurseryId): FirePlan
    {
        $defaults = config('fire_safety.procedure');
        $plan = FirePlan::firstOrCreate(['nursery_id' => $nurseryId], [
            'updated_by' => Auth::id(),
            'instructions' => $defaults['instructions'],
            'staff_responsibilities' => $defaults['staff_responsibilities'],
            'risk_notes' => $defaults['risk_notes'],
        ]);

        if (blank($plan->instructions) && blank($plan->staff_responsibilities) && blank($plan->risk_notes)) {
            $plan->update([
                'instructions' => $defaults['instructions'],
                'staff_responsibilities' => $defaults['staff_responsibilities'],
                'risk_notes' => $defaults['risk_notes'],
                'updated_by' => Auth::id(),
            ]);
        }

        return $plan;
    }

    private function storeLegacyPlanMap(int $nurseryId, FirePlan $plan, $upload): void
    {
        DB::transaction(function () use ($nurseryId, $plan, $upload) {
            FireEvacuationMapVersion::where('nursery_id', $nurseryId)->update(['is_current' => false]);
            $directory = 'uploads/fire-evacuation-maps/' . $nurseryId;
            File::ensureDirectoryExists(public_path($directory));
            $filename = Str::uuid() . '.' . strtolower($upload->getClientOriginalExtension());
            $upload->move(public_path($directory), $filename);
            $path = $directory . '/' . $filename;
            $version = ((int) FireEvacuationMapVersion::where('nursery_id', $nurseryId)->max('version')) + 1;
            FireEvacuationMapVersion::create([
                'nursery_id' => $nurseryId,
                'uploaded_by' => Auth::id(),
                'version' => $version,
                'is_current' => true,
                'map_path' => $path,
                'original_filename' => $upload->getClientOriginalName(),
                'mime_type' => $upload->getClientMimeType(),
                'uploaded_at' => now(),
            ]);
            $plan->update(['map_path' => $path]);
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

    private function authorizeDrill(FireDrill $drill, int $nurseryId): void
    {
        abort_unless((int) $drill->nursery_id === $nurseryId, 403);
    }
}
