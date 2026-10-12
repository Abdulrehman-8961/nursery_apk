@extends('layouts.app')

@section('page_heading', $policy->title)

@section('content')
<div class="container policy-page">
    <div class="page-hero policy-no-print">
        <div><span class="hero-tag">{{ $policy->category }}</span><h1 class="display-6 fw-bold mb-2">{{ $policy->title }}</h1><p class="text-muted mb-0">Reference policy · no signature boxes or annual ticking.</p></div>
        <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-secondary" href="{{ route('compliance.policies.index') }}">All policies</a><a class="btn btn-outline-secondary" href="{{ route('compliance.policies.history', $policy) }}">Version history</a><a class="btn btn-outline-primary" href="{{ route('compliance.policies.download', $policy) }}">Download PDF</a><button class="btn btn-outline-dark" onclick="window.print()">Print</button>@if($isOwner)<a class="btn btn-primary" href="{{ route('compliance.policies.edit', $policy) }}">Edit</a>@endif</div>
    </div>
    @if(session('status'))<div class="alert alert-success policy-no-print">{{ session('status') }}</div>@endif
    <article class="policy-paper">
        <header><div><span>{{ $policy->category }}</span><h1>{{ $policy->title }}</h1></div><span class="badge bg-{{ $policy->status === 'current' ? 'success' : 'secondary' }}">{{ ucfirst($policy->status) }}</span></header>
        @include('compliance.policies._content', ['content' => $policy->content])
        <footer class="policy-meta"><div><strong>Version</strong><span>{{ $policy->version }}</span></div><div><strong>Effective date</strong><span>{{ $policy->effective_date?->format('d F Y') ?: 'Not set' }}</span></div><div><strong>Last reviewed</strong><span>{{ $policy->last_reviewed_at?->format('d F Y') ?: 'Not set' }}</span></div><div><strong>Next review</strong><span>{{ $policy->next_review_at?->format('d F Y') ?: 'Not set' }}</span></div></footer>
    </article>
    @if($isOwner)
        <section class="section-card mt-4 policy-no-print"><h2 class="section-title">Review policy with no changes</h2><p class="section-subtitle">This updates the review dates and keeps version {{ $policy->version }}.</p><form method="POST" action="{{ route('compliance.policies.review', $policy) }}" class="row g-3 align-items-end">@csrf<div class="col-md-4"><label class="form-label">Reviewed on</label><input type="date" class="form-control" name="reviewed_at" value="{{ today()->toDateString() }}" required></div><div class="col-md-4"><label class="form-label">Next review</label><input type="date" class="form-control" name="next_review_at" value="{{ today()->addYear()->toDateString() }}" required></div><div class="col-md-4"><button class="btn btn-success">Confirm no-change review</button></div></form></section>
    @endif
</div>
<style>
.policy-page{max-width:980px}.policy-paper{background:#fff;border:1px solid #dce4e0;border-radius:20px;padding:38px;box-shadow:0 10px 35px rgba(42,74,61,.07)}.policy-paper>header{display:flex;justify-content:space-between;gap:20px;border-bottom:2px solid #315f4d;padding-bottom:18px;margin-bottom:28px}.policy-paper>header span:first-child{color:#597269;font-size:.85rem}.policy-paper>header h1{font-size:1.7rem;margin:.35rem 0 0}.policy-copy h2{font-size:1.04rem;margin:24px 0 8px;color:#315f4d}.policy-copy p{line-height:1.65;margin:0 0 9px}.policy-bullet{display:flex;gap:10px;margin:7px 0 7px 18px;line-height:1.5}.policy-bullet>span{color:#315f4d}.policy-space{height:5px}.policy-meta{margin-top:32px;border-top:1px solid #dce4e0;padding-top:20px;display:grid;grid-template-columns:repeat(4,1fr);gap:15px}.policy-meta div{display:flex;flex-direction:column}.policy-meta strong{font-size:.75rem;text-transform:uppercase;color:#6b7872}.policy-meta span{margin-top:4px}@media(max-width:700px){.policy-paper{padding:22px}.policy-meta{grid-template-columns:1fr 1fr}}@media print{.dashboard-sidebar,.dashboard-topbar,.policy-no-print{display:none!important}.dashboard-main{padding:0!important}.policy-paper{box-shadow:none;border:0;padding:0}.policy-page{max-width:none}}
</style>
@endsection
