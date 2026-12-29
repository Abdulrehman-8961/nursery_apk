@extends('layouts.app')
@section('page_heading','Fire Drill Record')
@section('content')
<div class="container">
    <div class="page-hero"><div><span class="hero-tag">Fire Safety / Historical Record</span><h1 class="display-6 fw-bold mb-2">Fire drill — {{ $drill->drill_date->format('d/m/Y') }}</h1><p class="text-muted mb-0">Saved record, safety checks and action follow-up.</p></div><div class="d-flex gap-2"><a class="btn btn-primary" href="{{ route('fire-safety.drills.download-one',$drill) }}">Print / PDF</a><a class="btn btn-outline-primary" href="{{ route('fire-safety.drills.edit',$drill) }}">Edit</a></div></div>
    @include('fire_safety._nav')
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

    <div class="section-card mb-3">
        <div class="row g-3">
            @foreach([
                'Date' => $drill->drill_date->format('d/m/Y'),
                'Time' => $drill->drill_time ? substr($drill->drill_time,0,5) : '—',
                'Children present' => $drill->child_count,
                'Staff present' => $drill->staff_count,
                'Evacuation time' => $drill->evacuation_seconds ? $drill->evacuation_seconds.' seconds' : '—',
                'Assembly point' => $drill->assembly_point ?: '—',
                'Completed by' => $drill->completed_by_name ?: ($drill->recorder?->name ?? '—'),
                'Outcome' => $drill->outcome === 'action_required' ? 'Action Required' : 'Satisfactory',
            ] as $label => $display)
                <div class="col-md-3"><div class="text-muted small">{{ $label }}</div><div class="fw-semibold">{{ $display }}</div></div>
            @endforeach
        </div>
    </div>

    <div class="section-card mb-3"><h2 class="section-title mb-3">Safety checks</h2><div class="row g-3">
        @foreach([
            'All children accounted for' => $drill->all_children_accounted_for,
            'Alarm / warning given' => $drill->alarm_warning_given,
            'Exit route clear' => $drill->exit_route_clear,
            'Assembly point reached' => $drill->assembly_point_reached,
            'Any problems?' => $drill->had_problems,
        ] as $label => $answer)
            <div class="col-md"><div class="border rounded p-3 h-100"><div class="small text-muted">{{ $label }}</div><strong>{{ is_null($answer) ? 'Not recorded' : ($answer ? 'Yes' : 'No') }}</strong></div></div>
        @endforeach
    </div></div>

    <div class="section-card mb-3"><h2 class="section-title">Action and comments</h2><div class="row g-3"><div class="col-md-6"><div class="text-muted small">Action needed</div><div class="border rounded p-3 mt-1" style="white-space:pre-wrap">{{ $drill->action_needed ?: '—' }}</div></div><div class="col-md-6"><div class="text-muted small">Comments</div><div class="border rounded p-3 mt-1" style="white-space:pre-wrap">{{ $drill->comments ?: ($drill->details ?: '—') }}</div></div></div></div>

    @if($drill->action_status !== 'not_required')
        <div class="alert {{ $drill->action_status === 'open' ? 'alert-warning' : 'alert-success' }}"><strong>Follow-up {{ $drill->action_status }}</strong> · Due {{ $drill->action_due_on?->format('d/m/Y') ?: 'not set' }}@if($drill->action_completed_at) · Resolved {{ $drill->action_completed_at->format('d/m/Y H:i') }} by {{ $drill->actionCompleter?->name ?? 'staff' }}@endif</div>
    @endif

    <div class="d-flex flex-wrap gap-2">
        @if($currentMap)<a class="btn btn-outline-primary" href="{{ route('fire-safety.maps.show',$currentMap) }}">Current evacuation map</a>@endif
        <a class="btn btn-outline-secondary" href="{{ route('fire-safety.drills.index') }}">Back to log</a>
        <form method="POST" action="{{ route('fire-safety.drills.destroy',$drill) }}" onsubmit="return confirm('Remove this fire drill record?')">@csrf @method('DELETE')<button class="btn btn-outline-danger">Remove</button></form>
    </div>
</div>
@endsection
