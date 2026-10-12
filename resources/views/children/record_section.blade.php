@extends('layouts.app')

@section('page_heading', $meta['title'])

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ $meta['title'] }}</h2>
                <p class="section-subtitle mb-0">{{ $meta['subtitle'] }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ $meta['primary_action']['route'] }}">{{ $meta['primary_action']['label'] }}</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('children.records') }}">Child Records</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Children</div>
                    <div class="h4 mb-0">{{ $stats['total'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Ready</div>
                    <div class="h4 mb-0">{{ $stats['ready'] }}</div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Needs review</div>
                    <div class="h4 mb-0">{{ $stats['review'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ $meta['title'] }} checklist</h2>
                <p class="section-subtitle mb-0">Each row opens the matching child profile tab for updates.</p>
            </div>
        </div>

        @if ($rows->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No children yet.</p>
                <span class="text-muted small">Add children before reviewing this section.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Room</th>
                            <th>Status</th>
                            <th>Details</th>
                            <th class="text-end">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php($child = $row['child'])
                            <tr>
                                <td class="fw-semibold">{{ $child->name }}</td>
                                <td>{{ $child->room?->name ?? 'No room' }}</td>
                                <td>
                                    <span class="badge {{ $row['badge_class'] }}">{{ $row['status'] }}</span>
                                </td>
                                <td>
                                    <div class="d-grid gap-1">
                                        @foreach ($row['details'] as $detail)
                                            <span class="small">{{ $detail }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        @foreach ($row['actions'] as $action)
                                            <a class="btn btn-outline-primary btn-sm" href="{{ $action['url'] }}">{{ $action['label'] }}</a>
                                        @endforeach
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
