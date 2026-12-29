@extends('layouts.app')

@section('page_heading', 'Staff References')

@push('styles')
<style>
    .reference-shell{max-width:1050px}.confidential-banner{background:#fff5f3;border:1px solid #efcbc5;border-radius:16px;padding:16px}.reference-switch{display:grid;grid-template-columns:1fr 1fr;gap:12px}.reference-tab{display:block;border:1px solid #dfe5e2;border-radius:14px;padding:14px;text-decoration:none;color:#26332d;background:#fff}.reference-tab.active{border-color:#477663;background:#edf8f3;box-shadow:0 5px 18px rgba(52,91,74,.09)}.reference-card{background:#fff;border:1px solid #e0e6e3;border-radius:18px;padding:24px}.reference-card h2{font-size:1.08rem;font-weight:700}.office-box{background:#f3f6fb;border:1px solid #dce3ef;border-radius:15px;padding:18px}.choice-row{display:flex;gap:18px;flex-wrap:wrap}.reference-actions{position:sticky;bottom:0;background:rgba(255,255,255,.97);border-top:1px solid #dfe5e2;padding:14px 0;z-index:5}.required-dot{color:#b42318}@media(max-width:600px){.reference-switch{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@php
    $reference = $references->get($activeNumber);
    $value = fn($field) => old($field, $reference->{$field});
    $currentStatus = old('status', $reference->status ?: 'draft');
@endphp
<div class="container reference-shell">
    <div class="page-hero">
        <div><span class="hero-tag">Staff / Recruitment</span><h1 class="display-6 fw-bold mb-2">Staff Reference Form</h1><p class="text-muted mb-0">{{ $staff->name }} · complete and retain two independent references.</p></div>
    </div>
    @include('staff.partials.tabs', ['active' => 'references'])
    {{-- Visible page buttons (the page hero is hidden site-wide). --}}
    <div class="d-flex flex-wrap justify-content-end gap-2 mb-3"><a class="btn btn-outline-secondary" href="{{ route('staff.references.download', $staff) }}"><i class="fa-solid fa-print me-1"></i> Print reference pack</a><a class="btn btn-outline-primary" href="{{ route('staff.documents.index', $staff) }}">Staff file</a><a class="btn btn-outline-dark" href="{{ route('staff.edit', $staff) }}">Back</a></div>

    <div class="confidential-banner mb-3"><strong><i class="fa-solid fa-lock me-1"></i> Confidential – Recruitment</strong><br><span class="small">These referee responses and office checks are restricted to the nursery owner and handled under recruitment, safeguarding and data-protection procedures.</span></div>
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><strong>Please check Reference {{ $activeNumber }}.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="reference-switch mb-4">
        @foreach([1,2] as $number)
            @php($item = $references->get($number))
            <a class="reference-tab {{ $activeNumber === $number ? 'active' : '' }}" href="{{ route('staff.references', [$staff, 'reference' => $number]) }}">
                <div class="d-flex justify-content-between">
                    <strong>Reference {{ $number }}</strong>
                    <span class="badge {{ $item->status === 'completed' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($item->status ?: 'draft') }}</span>
                </div>
                <small class="text-muted">
                    {{ $item->referee_name ?: 'Referee not entered' }}
                    @if($item->received)
                        · received
                    @endif
                </small>
            </a>
        @endforeach
    </div>

    <form method="POST" action="{{ route('staff.references.update', [$staff, $activeNumber]) }}">
        @csrf @method('PUT')<input type="hidden" name="reference_number" value="{{ $activeNumber }}">
        <div class="d-grid gap-4">
            <section class="reference-card">
                <h2>Candidate details</h2>
                <div class="row g-3 mt-1"><div class="col-md-6"><label class="form-label">Candidate name</label><input class="form-control" value="{{ $staff->name }}" readonly></div><div class="col-md-6"><label class="form-label">Position applied for <span class="required-dot">*</span></label><input class="form-control" name="candidate_position" value="{{ $value('candidate_position') }}"></div></div>
            </section>

            <section class="reference-card">
                <h2>Reference {{ $activeNumber }} – referee details</h2>
                <div class="row g-3 mt-1">
                    <div class="col-md-6"><label class="form-label">Referee name <span class="required-dot">*</span></label><input class="form-control" name="referee_name" value="{{ $value('referee_name') }}"></div>
                    <div class="col-md-6"><label class="form-label">Job title / organisation <span class="required-dot">*</span></label><input class="form-control" name="referee_job_organisation" value="{{ $value('referee_job_organisation') }}"></div>
                    <div class="col-md-6"><label class="form-label">Relationship to candidate <span class="required-dot">*</span></label><input class="form-control" name="relationship_to_candidate" value="{{ $value('relationship_to_candidate') }}"></div>
                    <div class="col-md-6"><label class="form-label">How long have you known the candidate? <span class="required-dot">*</span></label><input class="form-control" name="known_duration" value="{{ $value('known_duration') }}"></div>
                    <div class="col-md-6"><label class="form-label">Email <span class="required-dot">*</span></label><input class="form-control" type="email" name="referee_email" value="{{ $value('referee_email') }}"></div>
                    <div class="col-md-6"><label class="form-label">Telephone <span class="required-dot">*</span></label><input class="form-control" name="referee_phone" value="{{ $value('referee_phone') }}"></div>
                </div>
            </section>

            <section class="reference-card">
                <h2>Please comment briefly</h2>
                <div class="row g-3 mt-1">
                    <div class="col-md-6"><label class="form-label">Reliability &amp; Attendance <span class="required-dot">*</span></label><textarea class="form-control" rows="4" name="reliability_attendance">{{ $value('reliability_attendance') }}</textarea></div>
                    <div class="col-md-6"><label class="form-label">Professionalism &amp; Attitude <span class="required-dot">*</span></label><textarea class="form-control" rows="4" name="professionalism_attitude">{{ $value('professionalism_attitude') }}</textarea></div>
                    <div class="col-md-6"><label class="form-label">Ability to work with children and colleagues <span class="required-dot">*</span></label><textarea class="form-control" rows="4" name="children_colleagues">{{ $value('children_colleagues') }}</textarea></div>
                    <div class="col-md-6"><label class="form-label">Suitability for the role <span class="required-dot">*</span></label><textarea class="form-control" rows="4" name="suitability_role">{{ $value('suitability_role') }}</textarea></div>
                </div>
            </section>

            <section class="reference-card">
                <h2>Safeguarding and recommendation</h2>
                <label class="form-label fw-semibold">Are you aware of any reason why the candidate should not work with children? <span class="required-dot">*</span></label>
                <div class="choice-row mb-3">@foreach($safeguardingOptions as $optionKey=>$optionLabel)<label class="form-check"><input class="form-check-input" type="radio" name="safeguarding_concern" value="{{ $optionKey }}" @checked($value('safeguarding_concern') === $optionKey)> <span class="form-check-label">{{ $optionLabel }}</span></label>@endforeach</div>
                <label class="form-label">If Yes, provide details</label><textarea class="form-control mb-3" rows="3" name="safeguarding_details">{{ $value('safeguarding_details') }}</textarea>
                <label class="form-label fw-semibold">Would you recommend this candidate? <span class="required-dot">*</span></label>
                <div class="choice-row mb-3">@foreach($recommendations as $optionKey=>$optionLabel)<label class="form-check"><input class="form-check-input" type="radio" name="recommendation" value="{{ $optionKey }}" @checked($value('recommendation') === $optionKey)> <span class="form-check-label">{{ $optionLabel }}</span></label>@endforeach</div>
                <div class="row g-3"><div class="col-md-8"><label class="form-label">Referee signature / typed name <span class="required-dot">*</span></label><input class="form-control" name="referee_signature" value="{{ $value('referee_signature') }}"></div><div class="col-md-4"><label class="form-label">Date <span class="required-dot">*</span></label><input class="form-control" type="date" name="referee_signed_on" value="{{ old('referee_signed_on', optional($reference->referee_signed_on)->format('Y-m-d')) }}"></div></div>
            </section>

            <section class="office-box">
                <h2 class="h5 fw-bold">For office use</h2>
                <div class="row g-3 mt-1">
                    <div class="col-12"><input type="hidden" name="received" value="0"><label class="form-check"><input class="form-check-input" type="checkbox" name="received" value="1" @checked(old('received', $reference->received))> <span class="form-check-label fw-semibold">Reference {{ $activeNumber }} received</span></label></div>
                    <div class="col-md-6"><label class="form-label">Checked by <span class="required-dot">*</span></label><input class="form-control" name="checked_by" value="{{ $value('checked_by') }}"></div>
                    <div class="col-md-6"><label class="form-label">Date <span class="required-dot">*</span></label><input class="form-control" type="date" name="checked_on" value="{{ old('checked_on', optional($reference->checked_on)->format('Y-m-d')) }}"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Outcome <span class="required-dot">*</span></label><div class="choice-row">@foreach($outcomes as $optionKey=>$optionLabel)<label class="form-check"><input class="form-check-input" type="radio" name="outcome" value="{{ $optionKey }}" @checked($value('outcome') === $optionKey)> <span class="form-check-label">{{ $optionLabel }}</span></label>@endforeach</div></div>
                    <div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" rows="4" name="office_notes">{{ $value('office_notes') }}</textarea></div>
                </div>
            </section>
        </div>

        <div class="reference-actions mt-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><span class="small text-muted">Current Reference {{ $activeNumber }} status: <strong>{{ ucfirst($currentStatus) }}</strong></span><div class="d-flex gap-2"><button class="btn btn-outline-primary" type="submit" name="status" value="draft">Save Draft</button><button class="btn btn-primary" type="submit" name="status" value="completed">Complete Reference {{ $activeNumber }}</button></div></div></div>
    </form>
</div>
@endsection
