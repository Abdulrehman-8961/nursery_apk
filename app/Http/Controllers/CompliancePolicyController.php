<?php

namespace App\Http\Controllers;

use App\Models\CompliancePolicy;
use App\Models\CompliancePolicyVersion;
use App\Services\CompliancePolicyCatalogue;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CompliancePolicyController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Request $request, CompliancePolicyCatalogue $catalogue)
    {
        $nursery = $this->resolveNursery(Auth::user());
        $catalogue->seedForNursery($nursery->id, Auth::id());

        $policies = CompliancePolicy::where('nursery_id', $nursery->id)
            ->orderBy('category')->orderBy('title')->get();

        if ($request->boolean('due')) {
            $policies = $policies->filter(fn ($policy) => $policy->next_review_at?->lte(today()));
        }

        return view('compliance.policies.index', [
            'policies' => $policies,
            'groupedPolicies' => $policies->groupBy('category'),
            'isOwner' => (Auth::user()->role ?? null) === 'nursery',
        ]);
    }

    public function show(CompliancePolicy $policy)
    {
        $this->authorizePolicy($policy);
        $policy->load('versions');

        return view('compliance.policies.show', [
            'policy' => $policy,
            'isOwner' => (Auth::user()->role ?? null) === 'nursery',
        ]);
    }

    public function edit(CompliancePolicy $policy)
    {
        $this->requireOwner();
        $this->authorizePolicy($policy);

        return view('compliance.policies.edit', compact('policy'));
    }

    public function update(Request $request, CompliancePolicy $policy)
    {
        $this->requireOwner();
        $this->authorizePolicy($policy);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'content_text' => ['required', 'string', 'max:50000'],
            'effective_date' => ['required', 'date'],
            'next_review_at' => ['required', 'date', 'after_or_equal:effective_date'],
            'status' => ['required', 'in:current,draft,archived'],
            'is_applicable' => ['nullable', 'boolean'],
            'change_summary' => ['required', 'string', 'max:1000'],
        ]);

        CompliancePolicyVersion::create([
            'compliance_policy_id' => $policy->id,
            'version' => $policy->version,
            'content' => $policy->content,
            'effective_date' => $policy->effective_date,
            'reviewed_at' => $policy->last_reviewed_at,
            'change_summary' => $validated['change_summary'],
            'created_by' => Auth::id(),
        ]);

        $policy->update([
            'title' => trim($validated['title']),
            'content' => ['text' => trim($validated['content_text'])],
            'version' => $this->nextVersion($policy->version),
            'effective_date' => $validated['effective_date'],
            'last_reviewed_at' => today(),
            'next_review_at' => $validated['next_review_at'],
            'status' => $validated['status'],
            'is_applicable' => $request->boolean('is_applicable'),
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('compliance.policies.show', $policy)
            ->with('status', 'Changed policy saved as version ' . $policy->version . '.');
    }

    public function review(Request $request, CompliancePolicy $policy)
    {
        $this->requireOwner();
        $this->authorizePolicy($policy);

        $validated = $request->validate([
            'reviewed_at' => ['required', 'date'],
            'next_review_at' => ['required', 'date', 'after:reviewed_at'],
        ]);

        $policy->update([
            'last_reviewed_at' => $validated['reviewed_at'],
            'next_review_at' => $validated['next_review_at'],
            'status' => 'current',
            'updated_by' => Auth::id(),
        ]);

        return back()->with('status', 'Policy reviewed with no changes; version remains ' . $policy->version . '.');
    }

    public function history(CompliancePolicy $policy)
    {
        $this->authorizePolicy($policy);

        return view('compliance.policies.history', [
            'policy' => $policy,
            'versions' => $policy->versions()->get(),
        ]);
    }

    public function download(CompliancePolicy $policy)
    {
        $nursery = $this->authorizePolicy($policy);
        $pdf = Pdf::loadView('pdf.compliance_policy', compact('policy', 'nursery'))->setPaper('a4');

        return $pdf->download($policy->slug . '-v' . $policy->version . '.pdf');
    }

    private function authorizePolicy(CompliancePolicy $policy)
    {
        $nursery = $this->resolveNursery(Auth::user());
        abort_unless((int) $policy->nursery_id === (int) $nursery->id, 403);
        return $nursery;
    }

    private function requireOwner(): void
    {
        abort_unless((Auth::user()->role ?? null) === 'nursery', 403);
    }

    private function resolveNursery($user)
    {
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->ownedNursery ?? $user->nursery;
        abort_unless($nursery, 403);
        return $nursery;
    }

    private function nextVersion(?string $version): string
    {
        $parts = array_map('intval', explode('.', $version ?: '1.0'));
        return ($parts[0] ?: 1) . '.' . (($parts[1] ?? 0) + 1);
    }
}
