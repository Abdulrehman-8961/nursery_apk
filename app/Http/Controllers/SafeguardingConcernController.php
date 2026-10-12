<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\SafeguardingConcern;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SafeguardingConcernController extends Controller
{
    public function __construct() { $this->middleware(['auth', 'verified', 'nursery.subscription']); }

    public function index()
    {
        $nursery = $this->nursery();
        $children = Child::where('nursery_id', $nursery->id)->orderBy('name')->get();
        $concerns = SafeguardingConcern::where('nursery_id', $nursery->id)->with(['child:id,name', 'reporter:id,name'])->latest('occurred_at')->get();
        return view('safeguarding.index', compact('nursery', 'children', 'concerns'));
    }

    public function store(Request $request)
    {
        $nursery = $this->nursery();
        SafeguardingConcern::create(array_merge($this->validated($request, $nursery->id), ['nursery_id' => $nursery->id, 'reported_by' => Auth::id(), 'confidential' => $request->boolean('confidential')]));
        return back()->with('status', 'Safeguarding concern recorded confidentially.');
    }

    public function edit(SafeguardingConcern $concern)
    {
        $nursery = $this->nursery(); $this->authorizeConcern($concern, $nursery->id);
        $children = Child::where('nursery_id', $nursery->id)->orderBy('name')->get();
        return view('safeguarding.edit', compact('nursery', 'children', 'concern'));
    }

    public function update(Request $request, SafeguardingConcern $concern)
    {
        $nursery = $this->nursery(); $this->authorizeConcern($concern, $nursery->id);
        $concern->update(array_merge($this->validated($request, $nursery->id), ['confidential' => $request->boolean('confidential')]));
        return redirect()->route('safeguarding.concerns.index')->with('status', 'Safeguarding concern updated.');
    }

    public function download(SafeguardingConcern $concern)
    {
        $nursery = $this->nursery(); $this->authorizeConcern($concern, $nursery->id); $concern->load(['child', 'reporter']);
        return Pdf::loadView('pdf.safeguarding_concern', compact('nursery', 'concern'))->download('safeguarding-concern-' . $concern->id . '.pdf');
    }

    private function validated(Request $request, int $nurseryId): array
    {
        $data = $request->validate([
            'child_id' => ['nullable', 'integer'], 'occurred_at' => ['required', 'date'],
            'concern_type' => ['required', Rule::in(['disclosure', 'injury_mark', 'behaviour_change', 'neglect', 'online_safety', 'staff_conduct', 'other'])],
            'concern_details' => ['required', 'string', 'max:15000'], 'immediate_action' => ['nullable', 'string', 'max:10000'],
            'designated_lead' => ['nullable', 'string', 'max:255'], 'external_referral' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['open', 'monitoring', 'referred', 'closed'])], 'follow_up_on' => ['nullable', 'date'], 'confidential' => ['nullable', 'boolean'],
        ]);
        if (!empty($data['child_id'])) abort_unless(Child::where('nursery_id', $nurseryId)->whereKey($data['child_id'])->exists(), 422, 'Invalid child.');
        return $data;
    }

    private function nursery()
    {
        $user = Auth::user(); abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery; abort_if(!$nursery, 404); return $nursery;
    }
    private function authorizeConcern(SafeguardingConcern $concern, int $nurseryId): void { abort_unless((int) $concern->nursery_id === $nurseryId, 403); }
}
