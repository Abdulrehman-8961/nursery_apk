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
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.records.sign-in-out') }}">Sign In / Out</a>
                @if ($canManageStaff)
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.index') }}">Staff Profiles</a>
                @endif
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Staff</div>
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

    @if ($section === 'key-children')
        <form class="section-card mb-3" method="GET" action="{{ route('staff.records.key-children') }}">
            <div class="row g-3 align-items-end">
                <div class="col-md-8"><label class="form-label">Choose one room</label><select class="form-select" name="room_id" required><option value="">Select a visible room</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected($selectedRoomId === $room->id)>{{ $room->name }}</option>@endforeach</select></div>
                <div class="col-md-4 d-flex gap-2"><button class="btn btn-primary" type="submit">View chart</button>@if($selectedRoomId)<a class="btn btn-outline-secondary" href="{{ route('staff.records.key-children.print', ['room_id'=>$selectedRoomId]) }}">Print PDF</a>@endif</div>
            </div>
        </form>
    @endif

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ $meta['title'] }} checklist</h2>
                <p class="section-subtitle mb-0">Each row opens the matching staff file or report.</p>
            </div>
        </div>

        @if ($rows->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No staff found.</p>
                <span class="text-muted small">Invite staff before reviewing this section.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Staff</th>
                            <th>Status</th>
                            <th>Details</th>
                            <th class="text-end">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php($member = $row['member'])
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $member->name }}</div>
                                    <div class="text-muted small">{{ $member->email }}</div>
                                </td>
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
