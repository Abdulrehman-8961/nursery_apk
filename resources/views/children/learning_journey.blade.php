@extends('layouts.app')

@section('page_heading', 'Learning Journey')

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Learning Journey</h2>
                <p class="section-subtitle mb-0">Child-focused journey view for profile, room, observations, and learning records at {{ $nursery->name }}.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ route('reports.child-logs.index') }}">Child Logs</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('tracking.learning-evidence') }}">Learning Evidence</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('children.overview') }}">Children Overview</a>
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
                    <div class="text-muted small">Observations</div>
                    <div class="h4 mb-0">{{ $stats['observations'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Portfolio items</div>
                    <div class="h4 mb-0">{{ $stats['portfolio'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Rooms used</div>
                    <div class="h4 mb-0">{{ $stats['rooms'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Children journey list</h2>
                <p class="section-subtitle mb-0">Open profile details, child logs, or learning evidence for each child.</p>
            </div>
        </div>

        @if ($children->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No children yet.</p>
                <span class="text-muted small">Add children to start learning journeys.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Room</th>
                            <th>Date of birth</th>
                            <th class="text-end">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($children as $child)
                            <tr>
                                <td class="fw-semibold">{{ $child->name }}</td>
                                <td>{{ $child->room?->name ?? 'No room' }}</td>
                                <td>{{ optional($child->date_of_birth)->format('d M Y') ?: 'Not set' }}</td>
                                <td>
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $child) }}?tab=getting-to-know">All About Me</a>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.child-logs.index', ['child_id' => $child->id]) }}">Logs</a>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('tracking.learning-evidence') }}">Evidence</a>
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
