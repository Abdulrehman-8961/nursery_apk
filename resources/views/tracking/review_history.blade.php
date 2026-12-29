@extends('layouts.app')

@section('page_heading', $type === '27_month' ? '27-Month Review History' : 'Termly Tracker History')

@section('content')
@php($isTwentySeven = $type === '27_month')
<div class="container">
    <div class="page-hero">
        <div><span class="hero-tag">Children / Tracking / History</span><h1 class="display-6 fw-bold mb-2">{{ $isTwentySeven ? '27-month review' : 'Termly tracker' }} history</h1><p class="text-muted mb-0">Open earlier drafts and completed reviews, or print a permanent copy.</p></div>
        <div class="d-flex flex-wrap gap-2"><a class="btn btn-primary" href="{{ route('tracking.reviews.create', ['type' => $type, 'child_id' => $selectedChildId]) }}">New review</a><a class="btn btn-outline-secondary" href="{{ route($isTwentySeven ? 'tracking.27-month-check' : 'tracking.termly-tracking') }}">Back</a></div>
    </div>

    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

    <div class="section-card mb-3">
        <form method="GET" action="{{ route('tracking.reviews.history') }}" class="row g-2 align-items-end">
            <input type="hidden" name="type" value="{{ $type }}">
            <div class="col-md-8"><label class="form-label">Child</label><select class="form-select" name="child_id"><option value="">All children</option>@foreach($children as $child)<option value="{{ $child->id }}" @selected((int)$selectedChildId === $child->id)>{{ $child->name }} — {{ $child->room?->name ?? 'No room' }}</option>@endforeach</select></div>
            <div class="col-md-4 d-flex gap-2"><button class="btn btn-primary" type="submit">Filter history</button><a class="btn btn-outline-secondary" href="{{ route('tracking.reviews.history', ['type' => $type]) }}">Clear</a></div>
        </form>
    </div>

    <div class="section-card">
        @if($reviews->isEmpty())
            <div class="placeholder-box"><p class="mb-1">No {{ $isTwentySeven ? '27-month reviews' : 'termly trackers' }} found.</p><span class="text-muted small">Create the first review to start the child's history.</span></div>
        @else
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Child</th><th>{{ $isTwentySeven ? 'Age at review' : 'Term' }}</th><th>Review date</th><th>Key person</th>@if(!$isTwentySeven)<th>Assessment</th>@endif<th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>@foreach($reviews as $item)
                    @php($completion = $item->assessmentCompletion())
                    <tr>
                        <td><div class="fw-semibold">{{ $item->child?->name ?? 'Removed child' }}</div><small class="text-muted">{{ $item->child?->room?->name ?? 'No room' }}</small></td>
                        <td>{{ $isTwentySeven ? ($item->child?->date_of_birth ? (int)$item->child->date_of_birth->diffInMonths($item->review_date).' months' : 'Unknown') : ($item->term ?: 'Not set') }}</td>
                        <td>{{ $item->review_date->format('d/m/Y') }}</td>
                        <td>{{ $item->keyPerson?->name ?? 'Not assigned' }}</td>
                        @if(!$isTwentySeven)<td><div class="small fw-semibold">{{ $completion['completed'] }}/{{ $completion['total'] }}</div><div class="progress" style="height:6px;min-width:100px"><div class="progress-bar" style="width:{{ $completion['percent'] }}%"></div></div></td>@endif
                        <td><span class="badge {{ $item->status === 'draft' ? 'bg-warning text-dark' : 'bg-success' }}">{{ ucfirst(str_replace('_', ' ', $item->status)) }}</span></td>
                        <td><div class="d-flex justify-content-end flex-wrap gap-1"><a class="btn btn-outline-primary btn-sm" href="{{ route('tracking.reviews.edit', $item) }}">Edit</a><a class="btn btn-outline-secondary btn-sm" href="{{ route('tracking.reviews.download', $item) }}">Print PDF</a><form method="POST" action="{{ route('tracking.reviews.destroy', $item) }}" onsubmit="return confirm('Remove this review permanently?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Remove</button></form></div></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
</div>
@endsection
