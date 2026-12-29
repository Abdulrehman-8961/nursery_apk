@extends('layouts.app')
@section('page_heading','Fire Drills')
@section('content')
<div class="container">
    <div class="page-hero"><div><span class="hero-tag">Compliance / Fire Safety</span><h1 class="display-6 fw-bold mb-2">Fire drill log</h1><p class="text-muted mb-0">Automatic history, individual records, follow-up actions and printable evidence.</p></div><div class="d-flex gap-2"><a class="btn btn-primary" href="{{ route('fire-safety.drills.create') }}">New fire drill</a><a class="btn btn-outline-secondary" href="{{ route('fire-safety.drills.download', request()->only('from','to')) }}">Print / PDF log</a></div></div>
    @include('fire_safety._nav')
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="section-card h-100"><div class="text-muted small">Recorded drills</div><div class="display-6 fw-bold">{{ $drills->total() }}</div></div></div>
        <div class="col-md-4"><div class="section-card h-100"><div class="text-muted small">Open follow-up actions</div><div class="display-6 fw-bold {{ $openActions ? 'text-danger' : 'text-success' }}">{{ $openActions }}</div></div></div>
        <div class="col-md-4"><div class="section-card h-100"><div class="text-muted small">Current evacuation map</div><div class="h4 fw-bold mb-1">{{ $currentMap ? 'Version '.$currentMap->version : 'Missing' }}</div>@if($currentMap)<a href="{{ route('fire-safety.maps.show',$currentMap) }}">Open map</a>@else<a href="{{ route('fire-safety.maps.index') }}">Create map</a>@endif</div></div>
    </div>

    <div class="section-card mb-3">
        <form class="row g-3 align-items-end" method="GET" action="{{ route('fire-safety.drills.index') }}">
            <div class="col-md-4"><label class="form-label">From date</label><input class="form-control" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
            <div class="col-md-4"><label class="form-label">To date</label><input class="form-control" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
            <div class="col-md-4 d-flex gap-2"><button class="btn btn-outline-primary">Filter log</button><a class="btn btn-outline-secondary" href="{{ route('fire-safety.drills.index') }}">Clear</a></div>
        </form>
    </div>

    <div class="section-card">
        <div class="section-header"><div><h2 class="section-title">Fire drill records</h2><p class="section-subtitle">Every saved record is added here automatically. Open, edit or print without entering it again.</p></div></div>
        @if($drills->isEmpty())
            <div class="placeholder-box">No fire drills found for this date range.</div>
        @else
            <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Date / time</th><th>Present</th><th>Evacuation</th><th>Accounted for</th><th>Result</th><th>Action</th><th class="text-end">Options</th></tr></thead><tbody>
            @foreach($drills as $drill)
                <tr class="{{ $drill->action_status === 'open' ? 'table-warning' : '' }}">
                    <td><strong>{{ $drill->drill_date->format('d/m/Y') }}</strong><br><small>{{ $drill->drill_time ? substr($drill->drill_time,0,5) : '—' }}</small></td>
                    <td>{{ $drill->child_count }} children<br>{{ $drill->staff_count }} staff</td>
                    <td>{{ $drill->evacuation_seconds ? $drill->evacuation_seconds.' seconds' : '—' }}</td>
                    <td>{{ is_null($drill->all_children_accounted_for) ? 'Legacy record' : ($drill->all_children_accounted_for ? 'Yes' : 'No') }}</td>
                    <td><span class="badge {{ $drill->outcome === 'action_required' ? 'bg-warning text-dark' : 'bg-success' }}">{{ $drill->outcome === 'action_required' ? 'Action Required' : 'Satisfactory' }}</span></td>
                    <td>@if($drill->action_status === 'open')<span class="badge bg-danger">Open</span><br><small>{{ $drill->action_needed }}</small>@elseif($drill->action_status === 'resolved')<span class="badge bg-success">Resolved</span>@else<span class="text-muted">None</span>@endif</td>
                    <td class="text-end"><div class="d-flex justify-content-end flex-wrap gap-1"><a class="btn btn-outline-primary btn-sm" href="{{ route('fire-safety.drills.show',$drill) }}">View</a><a class="btn btn-outline-secondary btn-sm" href="{{ route('fire-safety.drills.edit',$drill) }}">Edit</a><a class="btn btn-outline-secondary btn-sm" href="{{ route('fire-safety.drills.download-one',$drill) }}">Print</a></div></td>
                </tr>
            @endforeach
            </tbody></table></div>
            <div class="mt-3">{{ $drills->links() }}</div>
        @endif
    </div>
</div>
@endsection
