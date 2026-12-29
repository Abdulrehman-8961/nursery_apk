@extends('layouts.app')
@section('page_heading','Safeguarding Concerns')
@section('content')<div class="container">
<div class="page-hero"><div><span class="hero-tag">Compliance / Safety &amp; Safeguarding</span><h1 class="display-6 fw-bold mb-2">Safeguarding concern form</h1><p class="text-muted mb-0">Confidential concern record, immediate action, DSL/referral details and follow-up reminder.</p></div></div>
{{-- The rest of Safety & Safeguarding, as buttons on its main page (like Ofsted Readiness). --}}
<div class="d-flex flex-wrap gap-2 mb-3" aria-label="Safety and safeguarding pages">
    @foreach ([
        ['Fire Safety', 'fire-safety.drills.index', 'fa-fire-extinguisher'],
        ['Accident / Injury Forms', 'compliance.incidents.index', 'fa-user-injured'],
        ['Incident Reports', 'reports.incidents.index', 'fa-triangle-exclamation'],
        ['Medical Events', 'reports.medical-events.index', 'fa-kit-medical'],
        ['Child Medical & Health', 'children.records.medical', 'fa-notes-medical'],
        ['Safeguarding Policy', 'compliance.policies.index', 'fa-file-shield'],
        ['Required ID & Documents', 'children.records.required-id', 'fa-id-card'],
        ['Staff DBS Records', 'staff.records.dbs', 'fa-user-check'],
        ['Parent Communication', 'reports.parent-communication.index', 'fa-comments'],
    ] as [$safetyLabel, $safetyRoute, $safetyIcon])
        <a class="btn btn-outline-secondary btn-sm" href="{{ route($safetyRoute) }}"><i class="fa-solid {{ $safetyIcon }} me-1" aria-hidden="true"></i>{{ __($safetyLabel) }}</a>
    @endforeach
</div>
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<div class="alert alert-warning">These records contain sensitive information. Only authorised nursery staff should access or print them.</div>
<div class="section-card mb-3"><div class="section-header"><div><h2 class="section-title">Record a concern</h2></div></div><form method="POST" action="{{ route('safeguarding.concerns.store') }}">@csrf @include('safeguarding._form')<button class="btn btn-primary mt-3">Save concern</button></form></div>
<div class="section-card"><div class="section-header"><div><h2 class="section-title">Concern register</h2><p class="section-subtitle">{{ $concerns->count() }} record(s).</p></div></div>
@if($concerns->isEmpty())<div class="placeholder-box">No safeguarding concerns recorded.</div>@else<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Date</th><th>Child</th><th>Type</th><th>Status</th><th>Follow-up</th><th class="text-end">Actions</th></tr></thead><tbody>@foreach($concerns as $concern)<tr><td>{{ $concern->occurred_at->format('d/m/Y H:i') }}</td><td>{{ $concern->child?->name ?? 'Not child-specific' }}</td><td>{{ str_replace('_',' ',ucfirst($concern->concern_type)) }}</td><td><span class="badge {{ $concern->status==='closed' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($concern->status) }}</span></td><td>{{ optional($concern->follow_up_on)->format('d/m/Y') ?: '—' }}</td><td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('safeguarding.concerns.edit',$concern) }}">Open</a> <a class="btn btn-outline-secondary btn-sm" href="{{ route('safeguarding.concerns.download',$concern) }}">Print</a></td></tr>@endforeach</tbody></table></div>@endif
</div></div>@endsection
