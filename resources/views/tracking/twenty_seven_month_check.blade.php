@extends('layouts.app')

@section('page_heading', '27 Month Check')

@section('content')
<div class="container">
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">27 Month Check</h2>
                <p class="section-subtitle mb-0">Complete ideally at 27 months and no later than 35 months, together with the parent/carer.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ route('tracking.reviews.create', ['type' => '27_month']) }}"><i class="fa-solid fa-plus me-1"></i> New review</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('tracking.reviews.history', ['type' => '27_month']) }}">View history</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('children.records.all-about-me') }}">All About Me</a>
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
                    <div class="text-muted small">Review window</div>
                    <div class="h4 mb-0">{{ $stats['review_window'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">DOB missing</div>
                    <div class="h4 mb-0">{{ $stats['dob_missing'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Overdue</div>
                    <div class="h4 mb-0">{{ $stats['overdue'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Check list</h2>
                <p class="section-subtitle mb-0">Monitor the age window, continue saved drafts, and retain a printable review history.</p>
            </div>
        </div>

        @if ($rows->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No children yet.</p>
                <span class="text-muted small">Add children before reviewing 27 month checks.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Room</th>
                            <th>DOB</th>
                            <th>Age</th>
                            <th>Status</th>
                            <th class="text-end">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php($child = $row['child'])
                            <tr>
                                <td class="fw-semibold">{{ $child->name }}</td>
                                <td>{{ $child->room?->name ?? 'No room' }}</td>
                                <td>{{ optional($child->date_of_birth)->format('d M Y') ?: 'Missing' }}</td>
                                <td>{{ $row['age_months'] === null ? 'Unknown' : $row['age_months'] . ' months' }}</td>
                                <td><span class="badge {{ $row['badge_class'] }}">{{ $row['status'] }}</span></td>
                                <td>
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $child) }}?tab=getting-to-know">All About Me</a>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('tracking.learning-evidence') }}">Evidence</a>
                                        @if($row['latest_review'])<a class="btn btn-outline-secondary btn-sm" href="{{ route('tracking.reviews.download',$row['latest_review']) }}">Print</a><a class="btn btn-outline-secondary btn-sm" href="{{ route('tracking.reviews.edit',$row['latest_review']) }}">Edit latest</a>@endif
                                        <a class="btn btn-primary btn-sm" href="{{ route('tracking.reviews.create',['child_id'=>$child->id,'type'=>'27_month']) }}">New review</a>
                                        <a class="btn btn-outline-dark btn-sm" href="{{ route('tracking.reviews.history',['child_id'=>$child->id,'type'=>'27_month']) }}">History</a>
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
