<div class="d-flex flex-wrap gap-2 mb-4 risk-no-print d-print-none">
    <a class="btn btn-sm {{ request()->routeIs('risk-assessment.index') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('risk-assessment.index') }}">Weekly checks</a>
    <a class="btn btn-sm {{ request()->routeIs('compliance.risk-assessments.*') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('compliance.risk-assessments.index') }}">Templates &amp; history</a>
    @if(auth()->user()?->role === 'nursery')
        {{-- Owner-only setup page; staff only see the checks they fill in. --}}
        <a class="btn btn-sm {{ request()->routeIs('risk-assessment-items.*') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('risk-assessment-items.index') }}">Checklist items</a>
    @endif
    <a class="btn btn-sm {{ request()->routeIs('reports.risk-compliance.*') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('reports.risk-compliance.index') }}">Compliance report</a>
</div>
