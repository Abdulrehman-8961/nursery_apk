@extends('layouts.app')

@section('page_heading', 'Termly Tracking')

@section('content')
<div class="container">
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Termly Tracking</h2>
                <p class="section-subtitle mb-0">One child per tracker with 16 assessments across all development areas.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ route('tracking.reviews.create', ['type' => 'termly']) }}"><i class="fa-solid fa-plus me-1"></i> New tracker</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('tracking.reviews.history', ['type' => 'termly']) }}">View history</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('tracking.learning-evidence') }}">Learning Evidence</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('tracking.index') }}">Tracking Overview</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Children</div>
                    <div class="h4 mb-0">{{ $stats['children'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Completed trackers</div>
                    <div class="h4 mb-0">{{ $stats['completed_reviews'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Drafts</div>
                    <div class="h4 mb-0">{{ $stats['drafts'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Portfolio items</div>
                    <div class="h4 mb-0">{{ $stats['portfolio_items'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Term review checklist</h2>
                <p class="section-subtitle mb-0">Review each child before termly tracking is submitted or exported.</p>
            </div>
        </div>

        @if ($rows->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No children yet.</p>
                <span class="text-muted small">Add children before reviewing termly tracking.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Room</th>
                            <th>Term / status</th>
                            <th>Assessment</th>
                            <th>Observations</th>
                            <th>Portfolio</th>
                            <th class="text-end">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php($child = $row['child'])
                            <tr>
                                <td class="fw-semibold">{{ $child->name }}</td>
                                <td>{{ $child->room?->name ?? 'No room' }}</td>
                                <td><div class="fw-semibold">{{ $row['term'] ?: 'No term yet' }}</div><span class="badge {{ $row['badge_class'] }}">{{ $row['status'] }}</span></td>
                                <td style="min-width:115px"><div class="small fw-semibold">{{ $row['completion']['completed'] }}/{{ $row['completion']['total'] }} criteria</div><div class="progress" style="height:6px"><div class="progress-bar" style="width:{{ $row['completion']['percent'] }}%"></div></div></td>
                                <td>{{ $row['observations'] }}</td>
                                <td>{{ $row['portfolio'] }}</td>
                                <td>
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.child-logs.index', ['child_id' => $child->id]) }}">Logs</a>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $child) }}?tab=getting-to-know">Profile</a>
                                        @if($row['latest_review'])<a class="btn btn-outline-secondary btn-sm" href="{{ route('tracking.reviews.download',$row['latest_review']) }}">Print</a><a class="btn btn-outline-secondary btn-sm" href="{{ route('tracking.reviews.edit',$row['latest_review']) }}">Edit latest</a>@endif
                                        <a class="btn btn-primary btn-sm" href="{{ route('tracking.reviews.create',['child_id'=>$child->id,'type'=>'termly']) }}">New tracker</a>
                                        <a class="btn btn-outline-dark btn-sm" href="{{ route('tracking.reviews.history',['child_id'=>$child->id,'type'=>'termly']) }}">History</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
