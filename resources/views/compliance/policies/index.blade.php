@extends('layouts.app')

@section('page_heading', 'Policies')

@section('content')
<div class="container policy-library">
    <div class="page-hero">
        <div><span class="hero-tag">Compliance / Reference documents</span><h1 class="display-6 fw-bold mb-2">Policies</h1><p class="text-muted mb-0">Six organised sections with policy dates, status, review and version history. Evidence and operational logs remain in their own modules.</p></div>
        <div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="{{ route('ofsted-ready.inspection-dashboard') }}">Ofsted readiness</a><a class="btn btn-outline-primary" href="{{ route('compliance.policies.index', ['due' => 1]) }}">Review due</a></div>
    </div>

    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="policy-stat"><strong>{{ $policies->count() }}</strong><span>Policies and procedures</span></div></div>
        <div class="col-md-4"><div class="policy-stat"><strong>{{ $policies->where('status', 'current')->count() }}</strong><span>Current</span></div></div>
        <div class="col-md-4"><div class="policy-stat"><strong>{{ $policies->filter(fn($p) => $p->next_review_at?->lte(today()))->count() }}</strong><span>Review due</span></div></div>
    </div>

    @forelse($groupedPolicies as $category => $items)
        <section class="policy-category mb-4">
            <div class="policy-category-head"><h2>{{ $category }}</h2><span>{{ $items->count() }} documents</span></div>
            <div class="list-group list-group-flush">
                @foreach($items as $policy)
                    <a class="list-group-item list-group-item-action policy-row" href="{{ route('compliance.policies.show', $policy) }}">
                        <div><strong>{{ $policy->title }}</strong><div class="small text-muted">Version {{ $policy->version }} · last reviewed {{ $policy->last_reviewed_at?->format('d/m/Y') ?: 'not set' }} · next {{ $policy->next_review_at?->format('d/m/Y') ?: 'not set' }}</div></div>
                        <div class="text-end"><span class="badge {{ !$policy->is_applicable ? 'bg-secondary' : ($policy->next_review_at?->lte(today()) ? 'bg-warning text-dark' : 'bg-success') }}">{{ !$policy->is_applicable ? 'Not applicable' : ($policy->next_review_at?->lte(today()) ? 'Review due' : ucfirst($policy->status)) }}</span></div>
                    </a>
                @endforeach
            </div>
        </section>
    @empty
        <div class="alert alert-info">No policies found.</div>
    @endforelse
</div>
<style>
.policy-library{max-width:1150px}.policy-stat,.policy-category{background:#fff;border:1px solid #dfe6e2;border-radius:18px}.policy-stat{padding:20px;display:flex;flex-direction:column}.policy-stat strong{font-size:1.8rem;color:#315f4d}.policy-stat span{color:#66736d}.policy-category{overflow:hidden}.policy-category-head{padding:18px 20px;background:#f3f8f5;display:flex;justify-content:space-between;align-items:center}.policy-category-head h2{font-size:1.05rem;margin:0}.policy-category-head span{font-size:.82rem;color:#68756f}.policy-row{padding:16px 20px;display:flex;justify-content:space-between;gap:15px;align-items:center}
</style>
@endsection
