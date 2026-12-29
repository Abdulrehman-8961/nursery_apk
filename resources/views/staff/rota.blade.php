@extends('layouts.app')

@section('page_heading', __('Staff rota'))

@section('content')
<div class="container">
    @include('staff._attendance_tabs')

    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ __('Rota: week of :date', ['date' => $weekStart->format('d/m/Y')]) }}</h2>
                <p class="section-subtitle mb-0">{{ __('Plan each staff member\'s shifts and room. The cover check below compares planned staff with the children booked in each room.') }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.rota', ['week' => $weekStart->copy()->subWeek()->toDateString()]) }}" aria-label="{{ __('Previous week') }}"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.rota') }}">{{ __('This week') }}</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.rota', ['week' => $weekStart->copy()->addWeek()->toDateString()]) }}" aria-label="{{ __('Next week') }}"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                @if ($canManage)
                    <form method="POST" action="{{ route('staff.rota.copy-week') }}">
                        @csrf
                        <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
                        <button class="btn btn-outline-primary btn-sm" type="submit">{{ __('Copy last week') }}</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($staff->isEmpty())
            <div class="placeholder-box">
                <p class="mb-1">{{ __('No staff yet.') }}</p>
                <span class="text-muted small">{{ __('Add staff in Staff Profiles, then plan their shifts here.') }}</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0 nf-rota">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width: 150px">{{ __('Staff') }}</th>
                            @foreach ($days as $day)
                                <th class="text-center {{ $day->toDateString() === $today ? 'table-primary' : '' }}" style="min-width: 110px">
                                    {{ $day->format('D') }}<br><span class="small text-muted">{{ $day->format('d/m') }}</span>
                                </th>
                            @endforeach
                            <th class="text-end">{{ __('Hours') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            <tr>
                                <td class="fw-semibold">{{ $member->name }}</td>
                                @foreach ($days as $day)
                                    <td class="small">
                                        @foreach ($shiftsByCell->get($member->id . '|' . $day->toDateString(), collect()) as $shift)
                                            <div class="border rounded-2 px-2 py-1 mb-1 bg-light d-flex align-items-start gap-1">
                                                <div class="flex-grow-1">
                                                    <div class="fw-semibold">{{ $shift->label() }}</div>
                                                    <div class="text-muted">{{ $shift->room?->name ?? __('No room') }}@if ($shift->break_minutes) · {{ __(':m min break', ['m' => $shift->break_minutes]) }}@endif</div>
                                                    @if ($shift->note)<div class="text-muted">{{ $shift->note }}</div>@endif
                                                </div>
                                                @if ($canManage)
                                                    <form method="POST" action="{{ route('staff.rota.shifts.destroy', $shift) }}" data-confirm="{{ __('Remove this shift?') }}" onsubmit="return confirm(this.dataset.confirm)">
                                                        @csrf @method('DELETE')
                                                        <button class="btn btn-link btn-sm p-0 text-danger" type="submit" aria-label="{{ __('Remove shift') }}" title="{{ __('Remove shift') }}"><i class="fa-solid fa-xmark"></i></button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endforeach
                                    </td>
                                @endforeach
                                <td class="text-end fw-semibold">{{ rtrim(rtrim(number_format((float) ($hoursByStaff[$member->id] ?? 0), 2), '0'), '.') ?: '0' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($canManage && $staff->isNotEmpty())
        <div class="section-card mb-3">
            <h3 class="section-title h6">{{ __('Add a shift') }}</h3>
            <form method="POST" action="{{ route('staff.rota.shifts.store') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-4 col-xl-3">
                    <label class="form-label" for="rotaStaff">{{ __('Staff') }}</label>
                    <select id="rotaStaff" name="user_id" class="form-select" required>
                        @foreach ($staff as $member)
                            <option value="{{ $member->id }}" @selected(old('user_id') == $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-xl-2">
                    <label class="form-label" for="rotaRoom">{{ __('Room') }}</label>
                    <select id="rotaRoom" name="room_id" class="form-select">
                        <option value="">{{ __('No room') }}</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label" for="rotaDate">{{ __('Day') }}</label>
                    <select id="rotaDate" name="shift_date" class="form-select" required>
                        @foreach ($days as $day)
                            <option value="{{ $day->toDateString() }}">{{ $day->format('D d/m') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2 col-xl-1">
                    <label class="form-label" for="rotaStart">{{ __('Start') }}</label>
                    <input id="rotaStart" type="time" name="start_time" class="form-control" style="min-width: 110px" value="{{ old('start_time', '08:00') }}" required>
                </div>
                <div class="col-6 col-md-2 col-xl-1">
                    <label class="form-label" for="rotaEnd">{{ __('End') }}</label>
                    <input id="rotaEnd" type="time" name="end_time" class="form-control" style="min-width: 110px" value="{{ old('end_time', '16:00') }}" required>
                </div>
                <div class="col-6 col-md-2 col-xl-1">
                    <label class="form-label" for="rotaBreak">{{ __('Break (min)') }}</label>
                    <input id="rotaBreak" type="number" name="break_minutes" min="0" max="240" class="form-control" value="{{ old('break_minutes', 30) }}">
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label" for="rotaNote">{{ __('Note') }}</label>
                    <input id="rotaNote" name="note" maxlength="120" class="form-control" value="{{ old('note') }}" placeholder="{{ __('e.g. Opener') }}">
                </div>
                <div class="col-12">
                    <span class="small text-muted me-2">{{ __('Same shift on:') }}</span>
                    @foreach ($days as $day)
                        <label class="form-check form-check-inline small mb-0">
                            <input class="form-check-input" type="checkbox" name="repeat_days[]" value="{{ $day->toDateString() }}">
                            <span class="form-check-label">{{ $day->format('D') }}</span>
                        </label>
                    @endforeach
                    <button class="btn btn-primary ms-md-2" type="submit">{{ __('Add shift') }}</button>
                </div>
            </form>
        </div>
    @endif

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ __('Cover check') }}</h2>
                <p class="section-subtitle mb-0">{{ __('Planned staff in each room at 10am (AM) and 2pm (PM) against the children booked that day. Uses the room\'s ratio, or the EYFS minimum by age when no ratio is set.') }}</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Room') }}</th>
                        @foreach ($days as $day)
                            <th class="text-center">{{ $day->format('D d/m') }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cover as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['room']->name }}</td>
                            @foreach ($row['days'] as $date => $cell)
                                <td class="text-center small">
                                    @foreach (['am' => 'AM', 'pm' => 'PM'] as $part => $label)
                                        @php($c = $cell[$part])
                                        @if ($c['children'] === 0 && $c['planned'] === 0)
                                            <div class="text-muted">{{ $label }} –</div>
                                        @else
                                            <div class="{{ $c['short'] > 0 ? 'text-danger fw-semibold' : 'text-success' }}"
                                                title="{{ __(':children children booked, :needed staff needed, :planned planned', ['children' => $c['children'], 'needed' => $c['needed'], 'planned' => $c['planned']]) }}">
                                                {{ $label }} {{ $c['planned'] }}/{{ $c['needed'] }}
                                                @if ($c['short'] > 0)<i class="fa-solid fa-triangle-exclamation" aria-label="{{ __('Short') }}"></i>@endif
                                            </div>
                                        @endif
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-2 mb-0">{{ __('Each cell shows planned / needed staff. Red means fewer staff are planned than the ratio needs.') }}</p>
    </div>
</div>
@endsection
