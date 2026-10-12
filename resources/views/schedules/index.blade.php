@extends('layouts.app')

@section('page_heading', 'Daily Schedule')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
        <div>
            <div class="text-muted small">Nursery</div>
            <h1 class="h3 mb-1">Daily Schedule</h1>
            <div class="text-muted">{{ $nursery->name }} · {{ \Carbon\Carbon::parse($date)->format('D, d M Y') }}</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('schedules.index') }}" class="d-flex align-items-center gap-2">
                <label class="small text-muted mb-0" for="schedule-date">Date</label>
                <input id="schedule-date" type="date" name="date" value="{{ $date }}" class="form-control form-control-sm" style="max-width: 170px;">
                <button class="btn btn-sm btn-outline-primary" type="submit">Go</button>
            </form>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('weekly-plans.index', ['date' => $date]) }}">Weekly Plan</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('schedules.export.csv', ['date' => $date]) }}">Export CSV</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('schedules.export.pdf', ['date' => $date]) }}">Export PDF</a>
            <form method="POST" action="{{ route('schedules.share.ensure', ['schedule' => $schedule->id]) }}">
                @csrf
                <button class="btn btn-sm btn-outline-success" type="submit">Create share link</button>
            </form>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if (session('share_url'))
        <div class="alert alert-info d-flex flex-wrap align-items-center gap-2">
            <div class="small text-muted">Share link</div>
            <input class="form-control form-control-sm flex-grow-1" value="{{ session('share_url') }}" readonly onclick="this.select()">
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-bold mb-1">Please fix the following:</div>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="section-card mb-3">
        <div class="section-header">
            <div>
                <h2 class="section-title">Add schedule slot</h2>
                <p class="section-subtitle mb-0">Keep this page available for old daily timetable workflows.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('schedules.slots.store') }}" class="row g-3 align-items-end">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <div class="col-6 col-md-2">
                <label class="form-label">Start</label>
                <input type="time" name="start_time" class="form-control" value="{{ old('start_time', '09:00') }}" required>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">End</label>
                <input type="time" name="end_time" class="form-control" value="{{ old('end_time', '09:30') }}" required>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">Title</label>
                <input type="text" name="title" class="form-control" value="{{ old('title') }}" maxlength="160" placeholder="Morning welcome" required>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">Staff</label>
                <select name="staff_ids[]" class="form-select" multiple>
                    @foreach ($staff as $member)
                        <option value="{{ $member->id }}">{{ $member->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2">
                <button class="btn btn-primary w-100" type="submit">Add slot</button>
            </div>
            <div class="col-12">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes">{{ old('notes') }}</textarea>
            </div>
        </form>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Schedule slots</h2>
                <p class="section-subtitle mb-0">Edit times, notes, staff, or delete a slot.</p>
            </div>
        </div>

        @if ($schedule->slots->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No schedule slots yet.</p>
                <span class="text-muted small">Add the first slot above.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 110px;">Start</th>
                            <th style="width: 110px;">End</th>
                            <th>Title</th>
                            <th>Notes</th>
                            <th style="width: 220px;">Staff</th>
                            <th style="width: 90px;">Order</th>
                            <th class="text-end" style="width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedule->slots as $slot)
                            @php($updateFormId = 'schedule-slot-update-' . $slot->id)
                            <tr>
                                <td><input form="{{ $updateFormId }}" type="time" name="start_time" class="form-control form-control-sm" value="{{ substr((string) $slot->start_time, 0, 5) }}" required></td>
                                <td><input form="{{ $updateFormId }}" type="time" name="end_time" class="form-control form-control-sm" value="{{ substr((string) $slot->end_time, 0, 5) }}" required></td>
                                <td><input form="{{ $updateFormId }}" type="text" name="title" class="form-control form-control-sm" value="{{ $slot->title }}" maxlength="160" required></td>
                                <td><textarea form="{{ $updateFormId }}" name="notes" class="form-control form-control-sm" rows="2">{{ $slot->notes }}</textarea></td>
                                <td>
                                    @php($selectedStaff = $slot->staff->pluck('id')->map(fn ($id) => (int) $id)->all())
                                    <select form="{{ $updateFormId }}" name="staff_ids[]" class="form-select form-select-sm" multiple>
                                        @foreach ($staff as $member)
                                            <option value="{{ $member->id }}" @selected(in_array((int) $member->id, $selectedStaff, true))>{{ $member->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input form="{{ $updateFormId }}" type="number" name="sort_order" class="form-control form-control-sm" value="{{ $slot->sort_order }}" min="0"></td>
                                <td class="text-end">
                                    <form id="{{ $updateFormId }}" method="POST" action="{{ route('schedules.slots.update', ['slot' => $slot->id]) }}">
                                        @csrf
                                        @method('PUT')
                                    </form>
                                    <div class="d-flex justify-content-end gap-2">
                                        <button form="{{ $updateFormId }}" class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                        <form method="POST" action="{{ route('schedules.slots.destroy', ['slot' => $slot->id]) }}" onsubmit="return confirm('Delete this schedule slot?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                        </form>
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
