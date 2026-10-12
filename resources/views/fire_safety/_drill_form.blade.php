@php
    $record = $drill ?? null;
    $value = fn (string $field, $default = null) => old($field, $record?->{$field} ?? $default);
@endphp

@if($errors->any())
    <div class="alert alert-danger"><strong>Please check the fire drill form.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

@if($currentMap)
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Current site-specific evacuation map: <strong>version {{ $currentMap->version }}</strong></span>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('fire-safety.maps.show', $currentMap) }}" target="_blank">Open evacuation map</a>
    </div>
@else
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>No current evacuation map has been saved.</span>
        <a class="btn btn-sm btn-outline-dark" href="{{ route('fire-safety.maps.index') }}">Create or upload map</a>
    </div>
@endif

<form method="POST" action="{{ $action }}">
    @csrf
    @if(($method ?? 'POST') !== 'POST') @method($method) @endif

    <div class="section-card mb-3">
        <div class="section-header"><div><h2 class="section-title">Drill details</h2><p class="section-subtitle">Complete the same fields used by the supplied one-page fire drill record.</p></div></div>
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label">Date</label><input class="form-control" type="date" name="drill_date" value="{{ $value('drill_date', now()->toDateString()) instanceof \Carbon\Carbon ? $value('drill_date')->format('Y-m-d') : $value('drill_date', now()->toDateString()) }}" required></div>
            <div class="col-md-3"><label class="form-label">Time</label><input class="form-control" type="time" name="drill_time" value="{{ $value('drill_time') ? substr((string) $value('drill_time'), 0, 5) : '' }}"></div>
            <div class="col-md-3"><label class="form-label">Children present</label><input class="form-control" type="number" min="0" name="child_count" value="{{ $value('child_count', 0) }}"></div>
            <div class="col-md-3"><label class="form-label">Staff present</label><input class="form-control" type="number" min="0" name="staff_count" value="{{ $value('staff_count', 0) }}"></div>
            <div class="col-md-3"><label class="form-label">Evacuation time (seconds)</label><input class="form-control" type="number" min="1" name="evacuation_seconds" value="{{ $value('evacuation_seconds') }}"></div>
            <div class="col-md-5"><label class="form-label">Assembly point</label><input class="form-control" name="assembly_point" value="{{ $value('assembly_point') }}" placeholder="Site-specific assembly point"></div>
            <div class="col-md-4"><label class="form-label">Completed by</label><input class="form-control" name="completed_by_name" value="{{ $value('completed_by_name', auth()->user()->name) }}" required></div>
        </div>
    </div>

    <div class="section-card mb-3">
        <div class="section-header"><div><h2 class="section-title">Safety checks</h2><p class="section-subtitle">A No answer automatically opens a follow-up action.</p></div></div>
        <div class="row g-3">
            @foreach([
                'all_children_accounted_for' => 'All children accounted for',
                'alarm_warning_given' => 'Alarm / warning given',
                'exit_route_clear' => 'Exit route clear',
                'assembly_point_reached' => 'Assembly point reached',
            ] as $field => $label)
                <div class="col-md-6">
                    <fieldset class="border rounded p-3 h-100">
                        <legend class="float-none w-auto px-1 fs-6 fw-semibold mb-1">{{ $label }}</legend>
                        <div class="d-flex gap-4">
                            <label><input type="radio" name="{{ $field }}" value="1" @checked((string) $value($field) === '1') required> Yes</label>
                            <label><input type="radio" name="{{ $field }}" value="0" @checked((string) $value($field) === '0') required> No</label>
                        </div>
                    </fieldset>
                </div>
            @endforeach
            <div class="col-md-6">
                <fieldset class="border rounded p-3 h-100">
                    <legend class="float-none w-auto px-1 fs-6 fw-semibold mb-1">Any problems?</legend>
                    <div class="d-flex gap-4">
                        <label><input type="radio" name="had_problems" value="0" @checked((string) $value('had_problems') === '0') required> No</label>
                        <label><input type="radio" name="had_problems" value="1" @checked((string) $value('had_problems') === '1') required> Yes</label>
                    </div>
                </fieldset>
            </div>
            <div class="col-md-6">
                <label class="form-label">Outcome</label>
                <select class="form-select" name="outcome" required>
                    <option value="satisfactory" @selected($value('outcome', 'satisfactory') === 'satisfactory' || $value('outcome') === 'completed')>Satisfactory</option>
                    <option value="action_required" @selected($value('outcome') === 'action_required')>Action Required</option>
                </select>
            </div>
            <div class="col-12"><label class="form-label">Action needed</label><textarea class="form-control" name="action_needed" rows="3" placeholder="Required when there is a problem, a No answer or Action Required outcome">{{ $value('action_needed') }}</textarea></div>
            <div class="col-12"><label class="form-label">Comments</label><textarea class="form-control" name="comments" rows="3">{{ $value('comments', $record?->details) }}</textarea></div>
        </div>
    </div>

    <div class="section-card mb-3">
        <div class="section-header"><div><h2 class="section-title">Follow-up and reminders</h2><p class="section-subtitle">Open actions and due dates appear in the fire log, Ofsted action list and Calendar.</p></div></div>
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Action due date</label><input class="form-control" type="date" name="action_due_on" value="{{ $value('action_due_on') instanceof \Carbon\Carbon ? $value('action_due_on')->format('Y-m-d') : $value('action_due_on') }}"><div class="field-hint">If action is required and left blank, this defaults to seven days after the drill.</div></div>
            <div class="col-md-4"><label class="form-label">Next drill due</label><input class="form-control" type="date" name="next_due_on" value="{{ $value('next_due_on') instanceof \Carbon\Carbon ? $value('next_due_on')->format('Y-m-d') : $value('next_due_on') }}"></div>
            @if($record && in_array($record->action_status, ['open', 'resolved'], true))
                <div class="col-md-4"><label class="form-label">Follow-up status</label><select class="form-select" name="action_resolution"><option value="open" @selected($record->action_status === 'open')>Open</option><option value="resolved" @selected($record->action_status === 'resolved')>Resolved</option></select></div>
            @endif
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" name="submit_action" value="save">Save Record</button>
        @unless($record)<button class="btn btn-outline-primary" name="submit_action" value="save_print">Save &amp; Print</button>@endunless
        <a class="btn btn-outline-secondary" href="{{ $cancelUrl }}">Cancel</a>
    </div>
</form>
