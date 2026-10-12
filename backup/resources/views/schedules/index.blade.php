@extends('layouts.app')

@section('page_heading', 'Daily Schedule')

@section('content')
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css" integrity="sha512-MQXduO8IQnJVq1qmySpN87QQkiR1bZHtorbJBD0tzy7/0U9+YIC93QWHeGTEoojMVHWWNkoCp8V6OzVSYrX0oQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
   <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js" integrity="sha512-K/oyQtMXpxI4+K0W7H25UopjM8pzq0yrVdFdG21Fh5dBe91I40pDd9A4lzNlHPHBIP2cwZuoxaUSX0GJSObvGA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <div class="text-muted small">Nursery</div>
                <div class="fw-bold">{{ $nursery->name }}</div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <form method="GET" action="{{ route('schedules.index') }}" class="d-flex align-items-center gap-2">
                    <label class="small text-muted mb-0">Date</label>
                    <input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm"
                        style="max-width: 170px;">
                    <button class="btn btn-sm btn-outline-primary" type="submit">Go</button>
                </form>
                <a class="btn btn-sm btn-outline-secondary"
                    href="{{ route('schedules.export.csv', ['date' => $date]) }}">Export CSV</a>
                <a class="btn btn-sm btn-outline-secondary"
                    href="{{ route('schedules.export.pdf', ['date' => $date]) }}">Export PDF</a>
                <form method="POST" action="{{ route('schedules.share.ensure', ['schedule' => $schedule->id]) }}">
                    @csrf
                    {{-- <button class="btn btn-sm btn-outline-success" type="submit">Create share link</button> --}}
                </form>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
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
        @if (session('share_url'))
            <div class="alert alert-info d-flex align-items-center justify-content-between gap-2">
                <div class="small text-muted">Share link</div>
                <input class="form-control form-control-sm" value="{{ session('share_url') }}" readonly
                    onclick="this.select()">
            </div>
        @endif

        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <div class="fw-bold">Add slot</div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('schedules.slots.store') }}">
                            @csrf
                            <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">

                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small">Start</label>
                                    {{-- <input type="time" name="start_time" class="form-control form-control-sm" required>  --}}
                                    <input type="text" name="start_time" id="start_time"
                                        class="form-control form-control-sm timepicker">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">End</label>
                                    {{-- <input type="time" name="end_time" class="form-control form-control-sm" required>  --}}

                                    <input type="text" name="end_time" id="end_time"
                                        class="form-control form-control-sm timepicker">
                                </div>
                            </div>

                            <div class="mt-2">
                                <label class="form-label small">Title</label>
                                <input type="text" name="title" class="form-control form-control-sm"
                                    placeholder="Breakfast" required>
                            </div>

                            <div class="mt-2">
                                <label class="form-label small">Responsible staff (optional)</label>
                                <select name="staff_ids[]" class="form-select form-select-sm js-staff-select" multiple>
                                    @foreach ($staff as $member)
                                        <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->role }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mt-2">
                                <label class="form-label small">Notes (optional)</label>
                                <textarea name="notes" rows="3" class="form-control form-control-sm" placeholder="Any details..."></textarea>
                            </div>

                            <div class="mt-3">
                                <button class="btn btn-sm btn-primary" type="submit">Add</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex align-items-center justify-content-between">
                        <div class="fw-bold">Slots</div>
                        <div class="text-muted small">{{ $schedule->schedule_date->toFormattedDateString() }}</div>
                    </div>
                    <div class="card-body">
                        @if ($slots->isEmpty())
                            <div class="text-muted">No slots for this date yet.</div>
                        @else
                            <div class="d-flex flex-column gap-3">
                                @foreach ($slots as $slot)
                                    <div class="border rounded-3 p-3">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <div>
                                                <div class="fw-bold">{{ $slot->start_time }}–{{ $slot->end_time }} •
                                                    {{ $slot->title }}</div>
                                                @if ($slot->staff->count() > 0)
                                                    <div class="small text-muted">Staff:
                                                        {{ $slot->staff->pluck('name')->implode(', ') }}</div>
                                                @endif
                                                @if ($slot->notes)
                                                    <div class="small mt-1">{{ $slot->notes }}</div>
                                                @endif
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button class="btn btn-sm btn-outline-secondary" type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#editSlot{{ $slot->id }}">Edit</button>
                                                <form method="POST"
                                                    action="{{ route('schedules.slots.destroy', ['slot' => $slot->id]) }}"
                                                    onsubmit="return confirm('Delete this slot?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-danger"
                                                        type="submit">Delete</button>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="collapse mt-3" id="editSlot{{ $slot->id }}">
                                            <form method="POST"
                                                action="{{ route('schedules.slots.update', ['slot' => $slot->id]) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="row g-2">
                                                    <div class="col-6 col-md-3">
                                                        <label class="form-label small">Start</label>
                                                        <input type="time" name="start_time"
                                                            value="{{ substr($slot->start_time, 0, 5) }}"
                                                            class="form-control form-control-sm" required>
                                                    </div>
                                                    <div class="col-6 col-md-3">
                                                        <label class="form-label small">End</label>
                                                        <input type="time" name="end_time"
                                                            value="{{ substr($slot->end_time, 0, 5) }}"
                                                            class="form-control form-control-sm" required>
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small">Title</label>
                                                        <input type="text" name="title" value="{{ $slot->title }}"
                                                            class="form-control form-control-sm" required>
                                                    </div>
                                                </div>
                                                <div class="row g-2 mt-0">
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small">Responsible staff</label>
                                                        <select name="staff_ids[]"
                                                            class="form-select form-select-sm js-staff-select" multiple>
                                                            @foreach ($staff as $member)
                                                                <option value="{{ $member->id }}"
                                                                    {{ $slot->staff->contains('id', $member->id) ? 'selected' : '' }}>
                                                                    {{ $member->name }} ({{ $member->role }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label small">Notes</label>
                                                        <textarea name="notes" rows="3" class="form-control form-control-sm">{{ $slot->notes }}</textarea>
                                                    </div>
                                                </div>
                                                <div class="mt-2">
                                                    <button class="btn btn-sm btn-primary" type="submit">Save
                                                        changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.jQuery && jQuery.fn.select2) {
                jQuery('.js-staff-select').select2({
                    width: '100%',
                    placeholder: 'Select staff',
                });
            }
        });
    </script>
    <script>
    document.addEventListener("DOMContentLoaded", function () {

    flatpickr(".timepicker", {
        enableTime: true,
        noCalendar: true,
        dateFormat: "H:i",   // ✅ ye "10:00" format dega (fix for 10:001 issue)
        time_24hr: true,
        minuteIncrement: 1   // optional (1 min step)
    });

});
</script>
@endpush
