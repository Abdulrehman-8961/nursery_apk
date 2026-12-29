@extends('layouts.app')

@section('page_heading', 'Sign In / Out')

@section('content')
<div class="container">
    @include('staff._attendance_tabs', ['alerts' => false])
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Sign In / Out</h2>
                <p class="section-subtitle mb-0">Daily staff attendance register with AM/PM sign in and sign out controls.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                @if ($canManageStaff)
                    <a class="btn btn-primary btn-sm" href="{{ route('staff.index') }}">Staff Profiles</a>
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('staff-action-logs.index') }}">Staff Logs</a>
                @endif
                <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.staff-activity.index') }}">Staff Report</a>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Staff</div>
                    <div class="h4 mb-0">{{ $stats['total'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">DBS due soon</div>
                    <div class="h4 mb-0">{{ $stats['dbs_expiring'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Training due soon</div>
                    <div class="h4 mb-0">{{ $stats['training_expiring'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Open sessions</div>
                    <div class="h4 mb-0">{{ $stats['signed_in_today'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Sign in/out</h2>
                <p class="section-subtitle mb-0">Daily AM/PM attendance status for staff.</p>
            </div>
            <form method="GET" action="{{ route('staff.records.sign-in-out') }}" class="d-flex gap-2 align-items-end">
                <div>
                    <label class="form-label small mb-1">Date</label>
                    <input type="date" class="form-control form-control-sm" name="date" value="{{ $selectedDate }}">
                </div>
                <button type="submit" class="btn btn-outline-secondary btn-sm">Apply</button>
            </form>
        </div>

        @if ($staff->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No staff found.</p>
                <span class="text-muted small">Invite staff before using the sign in/out register.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Staff</th>
                            <th>Rooms</th>
                            <th>DBS</th>
                            <th>Training</th>
                            <th>AM</th>
                            <th>PM</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $member->name }}</div>
                                    <div class="text-muted small">{{ $member->email }}</div>
                                    @if ($canManageStaff)
                                        <a class="small" href="{{ route('staff.edit', $member) }}">Edit staff file</a>
                                    @endif
                                </td>
                                <td>
                                    @if ($member->rooms->isEmpty())
                                        <span class="text-muted">No rooms</span>
                                    @else
                                        {{ $member->rooms->pluck('name')->join(', ') }}
                                    @endif
                                </td>
                                <td>{{ optional($member->dbs_expiry_date)->format('d/m/Y') ?: 'Missing' }}</td>
                                <td>{{ optional($member->training_certificate_expiry_date)->format('d/m/Y') ?: 'Missing' }}</td>
                                @foreach (['am' => 'AM', 'pm' => 'PM'] as $period => $label)
                                    @php
                                        $sessionKey = $member->id . ':' . $period;
                                        $session = $sessions->get($sessionKey);
                                        $cycleCount = (int) ($sessionCounts->get($sessionKey) ?? 0);
                                        $roomOptions = $member->rooms->isNotEmpty() ? $member->rooms : $rooms;
                                        $isCheckedIn = (bool) $session?->checked_in_at;
                                        $isCheckedOut = (bool) $session?->checked_out_at;
                                        $isCurrentlyIn = $isCheckedIn && !$isCheckedOut;
                                        $canCheckIn = !$isCurrentlyIn;
                                        $canCheckOut = $isCurrentlyIn;
                                    @endphp
                                    <td style="min-width: 260px;">
                                        <div class="small mb-2">
                                            @if ($isCurrentlyIn)
                                                <span class="text-success">In {{ $session->checked_in_at->format('H:i') }}</span>
                                            @elseif ($isCheckedOut)
                                                <span class="text-muted">Last in {{ $session->checked_in_at?->format('H:i') }} / out {{ $session->checked_out_at->format('H:i') }}</span>
                                            @else
                                                <span class="text-muted">Not in</span>
                                            @endif
                                            @if ($cycleCount > 1)
                                                <span class="text-muted"> / {{ $cycleCount }} cycles</span>
                                            @endif
                                        </div>
                                        <form method="POST" action="{{ route('staff.attendance.store') }}" class="d-flex flex-wrap gap-1">
                                            @csrf
                                            <input type="hidden" name="staff_user_id" value="{{ $member->id }}">
                                            <input type="hidden" name="period" value="{{ $period }}">
                                            <select class="form-select form-select-sm" name="room_id" style="max-width: 150px;" required>
                                                <option value="">Room *</option>
                                                @foreach ($roomOptions as $room)
                                                    <option value="{{ $room->id }}" @selected((int) ($session?->room_id ?? 0) === (int) $room->id)>{{ $room->name }}</option>
                                                @endforeach
                                            </select>
                                            <button class="btn btn-success btn-sm" type="submit" name="action" value="check_in" @disabled(!$canCheckIn)>In</button>
                                            <button class="btn btn-outline-secondary btn-sm" type="submit" name="action" value="check_out" @disabled(!$canCheckOut)>Out</button>
                                        </form>
                                    </td>
                                @endforeach
                                <td class="text-end">
                                    <a class="btn btn-outline-secondary btn-sm"
                                        href="{{ route('staff.records.attendance-history', ['staff' => $member->id, 'date' => $selectedDate]) }}"
                                        title="View all sign in/out entries" aria-label="View all sign in/out entries">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                    </a>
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
