@extends('layouts.app')

@section('page_heading', 'Risk assessments')

@section('content')
<div class="container" style="max-width:1150px">
    <div class="page-hero"><div><span class="hero-tag">Compliance / Risk</span><h1 class="display-6 fw-bold mb-2">Risk assessment templates & history</h1><p class="text-muted mb-0">Daily, weekly, monthly, annual and trigger-based checklists with actions, completion evidence and PDF history.</p></div><div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="{{ route('compliance.index') }}">Compliance</a></div></div>
    @include('risk_assessments._nav')
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <div class="row g-3 mb-4">
        @foreach($templates as $key => $template)
            <div class="col-md-3"><div class="risk-template-card"><span>{{ $template['frequency'] }}</span><h2>{{ $template['title'] }}</h2><p>{{ collect($template['categories'])->flatten()->count() }} checklist items</p><a class="btn btn-primary btn-sm" href="{{ route('compliance.risk-assessments.create', ['frequency'=>$key]) }}">Start assessment</a></div></div>
        @endforeach
    </div>
    <section class="section-card mb-4"><div class="section-header"><div><h2 class="section-title">Additional / trigger-based</h2><p class="section-subtitle">Child-specific needs, activities and events created only when required.</p></div><a class="btn btn-outline-primary btn-sm" href="{{ route('compliance.risk-assessments.create', ['frequency'=>'additional']) }}">Start additional assessment</a></div><div class="d-flex flex-wrap gap-2">@foreach($additionalGroups as $group)<span class="badge text-bg-light border">{{ $group['label'] }}: {{ count($group['types']) }}</span>@endforeach</div></section>
    <section class="section-card"><div class="section-header"><div><h2 class="section-title">Audit history</h2><p class="section-subtitle">Saved drafts and completed assessments.</p></div><form method="GET"><select class="form-select form-select-sm" name="frequency" onchange="this.form.submit()"><option value="">All types</option>@foreach(['daily','weekly','monthly','annual','additional'] as $value)<option value="{{ $value }}" @selected($selectedFrequency===$value)>{{ ucfirst($value) }}</option>@endforeach</select></form></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Date</th><th>Assessment</th><th>Context</th><th>Status</th><th>Completed by</th><th></th></tr></thead><tbody>@forelse($assessments as $assessment)<tr><td>{{ $assessment->assessed_on->format('d M Y') }}</td><td><strong>{{ $assessment->title }}</strong><div class="small text-muted">{{ ucfirst($assessment->frequency) }}</div></td><td>{{ $assessment->context ?: '—' }}</td><td><span class="badge {{ $assessment->status==='completed'?'bg-success':'bg-warning text-dark' }}">{{ ucfirst($assessment->status) }}</span></td><td>{{ $assessment->completedBy?->name ?: '—' }}</td><td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('compliance.risk-assessments.edit',$assessment) }}">Open</a> <a class="btn btn-outline-secondary btn-sm" href="{{ route('compliance.risk-assessments.download',$assessment) }}">PDF</a></td></tr>@empty<tr><td colspan="6" class="text-center text-muted py-4">No assessments saved yet.</td></tr>@endforelse</tbody></table></div>{{ $assessments->links() }}</section>
</div>
<style>.risk-template-card{height:100%;background:#fff;border:1px solid #dfe6e2;border-radius:18px;padding:20px}.risk-template-card>span{font-size:.75rem;text-transform:uppercase;color:#6a7771}.risk-template-card h2{font-size:1.05rem;margin:6px 0}.risk-template-card p{font-size:.86rem;color:#6a7771}</style>
@endsection
