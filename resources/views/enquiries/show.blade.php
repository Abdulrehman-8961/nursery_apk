@extends('layouts.app')

@section('page_heading', __('Enquiry: :name', ['name' => $enquiry->child_name]))

@section('content')
<div class="container">
    @include('enquiries._nav', ['counts' => \App\Services\Enquiries::counts($enquiry->nursery)])

    <div class="row g-3">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('enquiries.update', $enquiry) }}" class="section-card h-100">
                @csrf @method('PUT')
                <div class="section-header align-items-start">
                    <div>
                        <h2 class="section-title d-flex flex-wrap align-items-center gap-2">
                            {{ $enquiry->child_name }}
                            <span class="badge {{ $enquiry->statusBadge() }}">{{ __($enquiry->statusLabel()) }}</span>
                            @if ($position)<span class="badge bg-dark">{{ __('Waiting list #:n', ['n' => $position]) }}</span>@endif
                        </h2>
                        <p class="section-subtitle mb-0">{{ __('Enquired :date · :source', ['date' => $enquiry->created_at->format('d/m/Y'), 'source' => __(\App\Models\Enquiry::SOURCES[$enquiry->source] ?? $enquiry->source)]) }}</p>
                    </div>
                </div>

                @include('enquiries._fields', ['e' => $enquiry])

                <hr>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label" for="eqStage">{{ __('Stage') }}</label>
                        <select id="eqStage" name="status" class="form-select">
                            @foreach (\App\Models\Enquiry::STATUSES as $key => $label)
                                @continue($key === 'enrolled' && !$enquiry->child_id)
                                <option value="{{ $key }}" @selected(old('status', $enquiry->status) === $key)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="eqVisit">{{ __('Visit') }}</label>
                        <input id="eqVisit" type="datetime-local" name="visit_at" class="form-control" value="{{ old('visit_at', $enquiry->visit_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="eqLost">{{ __('Reason (if lost)') }}</label>
                        <input id="eqLost" name="lost_reason" maxlength="160" class="form-control" value="{{ old('lost_reason', $enquiry->lost_reason) }}" placeholder="{{ __('e.g. Chose another nursery') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="eqNotes">{{ __('Staff notes') }}</label>
                        <textarea id="eqNotes" name="notes" rows="3" maxlength="2000" class="form-control">{{ old('notes', $enquiry->notes) }}</textarea>
                    </div>
                </div>
                <button class="btn btn-primary mt-3" type="submit">{{ __('Save') }}</button>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="section-card mb-3">
                @if ($enquiry->child)
                    <h3 class="section-title h6">{{ __('Enrolled') }}</h3>
                    <p class="mb-2">{{ __(':name is now a child at the nursery.', ['name' => $enquiry->child->name]) }}</p>
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $enquiry->child) }}">{{ __('Open child') }}</a>
                @elseif ($canEnrol)
                    <h3 class="section-title h6">{{ __('Enrol as a child') }}</h3>
                    <p class="small text-muted">{{ __('Creates the child with these details and sessions as their bookings. You can add the rest on their page.') }}</p>
                    <form method="POST" action="{{ route('enquiries.enrol', $enquiry) }}">
                        @csrf
                        <label class="form-label" for="enrolRoom">{{ __('Room') }}</label>
                        <select id="enrolRoom" name="room_id" class="form-select mb-2" required>
                            @foreach ($rooms as $room)
                                <option value="{{ $room->id }}" @selected($enquiry->room_id === $room->id)>{{ $room->name }}</option>
                            @endforeach
                        </select>
                        <label class="form-label" for="enrolStart">{{ __('Start date') }}</label>
                        <input id="enrolStart" type="date" name="start_date" class="form-control mb-3" value="{{ $enquiry->preferred_start_date?->toDateString() }}">
                        <button class="btn btn-success w-100" type="submit">{{ __('Enrol') }}</button>
                    </form>
                @else
                    <p class="small text-muted mb-0">{{ __('The nursery owner can enrol this child.') }}</p>
                @endif
            </div>
            @if ($canEnrol)
                <form method="POST" action="{{ route('enquiries.destroy', $enquiry) }}" data-confirm="{{ __('Delete this enquiry?') }}" onsubmit="return confirm(this.dataset.confirm)">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm" type="submit">{{ __('Delete enquiry') }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
