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
                <div class="col-md-8"><label class="form-label">Room</label><select class="form-select" name="room_id"><option value="">All rooms</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected($selectedRoomId === $room->id)>{{ $room->name }}</option>@endforeach</select></div>
                <div class="col-md-4 d-flex gap-2"><button class="btn btn-primary" type="submit">View chart</button><a class="btn btn-outline-secondary" href="{{ route('staff.records.key-children.print', array_filter(['room_id' => $selectedRoomId])) }}">Print PDF</a></div>
            </div>
        </form>
    @endif

    <div class="section-card">
        <div class="section-header">
            <div>
                @if ($section === 'key-children')
                    <h2 class="section-title">Key children chart</h2>
                    <p class="section-subtitle mb-0">Staff in order of rooms. Each child of the room is on its own row.</p>
                @else
                    <h2 class="section-title">{{ $meta['title'] }} checklist</h2>
                    <p class="section-subtitle mb-0">Each row opens the matching staff file or report.</p>
                @endif
            </div>
        </div>

        @if ($section === 'key-children' && $rows->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0 key-children-chart">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 30%">Staff</th>
                            <th style="width: 20%">Status</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php($member = $row['member'])
                            <tr>
                                <td class="align-top">
                                    <div class="fw-semibold">{{ $member->name }}</div>
                                    <div class="text-muted small">{{ data_get($member->staff_profile_details, 'job_title') ?: $member->email }}</div>
                                </td>
                                <td class="align-top"><span class="badge {{ $row['badge_class'] }}">{{ $row['status'] }}</span></td>
                                <td class="p-0">
                                    @forelse ($row['details'] as $child)
                                        <div class="px-3 py-2 @if (!$loop->last) border-bottom @endif">{{ $loop->iteration }}. {{ $child }}</div>
                                    @empty
                                        <div class="px-3 py-2 text-muted">No children in this room.</div>
                                    @endforelse
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif ($rows->isEmpty())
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
