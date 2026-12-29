@extends('layouts.app')

@section('page_heading', $type === '27_month' ? '27-Month Progress Review' : 'Termly Tracker')

@push('styles')
<style>
    .review-shell{max-width:1180px}.review-top{background:linear-gradient(135deg,#f4fbf8,#f7f4ff);border:1px solid #e6ece9;border-radius:22px;padding:24px}.review-profile{display:flex;align-items:center;gap:14px}.review-avatar{width:72px;height:72px;border-radius:18px;background:#e7f5ef;object-fit:cover;display:flex;align-items:center;justify-content:center;color:#356859;font-size:1.5rem}.tracker-card{border:1px solid #e7e9ee;border-radius:18px;overflow:hidden;background:#fff}.tracker-heading{padding:14px 18px;font-weight:700}.tracker-heading.green{background:#e9f8ef}.tracker-heading.pink{background:#fcecf3}.tracker-heading.blue{background:#eaf5fd}.tracker-heading.purple{background:#f3edfc}.tracker-heading.orange{background:#fff2df}.tracker-heading.teal{background:#e8f8f6}.tracker-heading.yellow{background:#fff8dc}.tracker-heading.indigo{background:#eeefff}.criterion-row{display:grid;grid-template-columns:minmax(220px,1fr) repeat(3,145px);align-items:center;border-top:1px solid #edf0f2}.criterion-label{padding:14px 18px}.status-choice{height:100%;padding:12px;text-align:center;border-left:1px solid #edf0f2}.status-choice label{cursor:pointer;margin:0}.status-choice input{width:18px;height:18px;vertical-align:middle;margin-right:5px}.status-beginning{color:#a23d48}.status-developing{color:#9a6815}.status-secure{color:#28734d}.area-notes{border-top:1px solid #edf0f2;padding:12px 18px;background:#fbfcfd}.review-section{border:1px solid #e4e9e7;border-radius:18px;overflow:hidden;background:#fff}.review-section-head{padding:15px 18px;background:#eef8f3}.review-number{display:inline-flex;width:30px;height:30px;border-radius:50%;align-items:center;justify-content:center;background:#3e725f;color:#fff;margin-right:9px}.parent-voice{background:#fff8e8;border:1px solid #f2dfad;border-radius:14px;padding:14px}.photo-frame{min-height:210px;border:2px dashed #cbd8d2;border-radius:18px;background:#f8fbfa;display:flex;align-items:center;justify-content:center;overflow:hidden}.photo-frame img{width:100%;height:240px;object-fit:cover}.review-actions{position:sticky;bottom:0;z-index:5;background:rgba(255,255,255,.96);border-top:1px solid #e4e8e6;padding:14px 0}.required-dot{color:#b42318}.validation-summary{border-left:4px solid #dc3545}@media(max-width:800px){.criterion-row{grid-template-columns:1fr}.status-choice{border-left:0;border-top:1px solid #edf0f2;text-align:left;padding-left:18px}.review-profile{align-items:flex-start}}
</style>
@endpush

@section('content')
@php
    $isTwentySeven = $type === '27_month';
    $assessment = old('assessment_data', $review?->assessment_data ?? []);
    $reviewValues = old('review_data', $review?->review_data ?? []);
    $selectedChildId = (int) old('child_id', $review?->child_id ?? $child?->id);
    $selectedChild = $children->firstWhere('id', $selectedChildId);
    $savedStatus = old('status', $review?->status ?? 'draft');
@endphp
<div class="container review-shell">
    @if(session('print_review_url'))
        <div class="alert alert-success">{{ session('status') }} If it doesn't start, <a href="{{ session('print_review_url') }}">click here</a>.</div>
        <script>window.addEventListener('load', function () { window.location.href = @json(session('print_review_url')); });</script>
    @endif
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <span class="hero-tag">Children / Tracking</span>
            <h1 class="h2 fw-bold mb-1">{{ $review ? 'Edit' : 'New' }} {{ $isTwentySeven ? '27-month progress review' : 'termly tracker' }}</h1>
            <p class="text-muted mb-0">{{ $isTwentySeven ? 'A parent-inclusive review designed for the 27–35 month window.' : 'Assess all 16 criteria for one child and one term.' }}</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="{{ route('tracking.reviews.history', ['type' => $type, 'child_id' => $selectedChildId ?: null]) }}"><i class="fa-solid fa-clock-rotate-left me-1"></i> History</a>
            <a class="btn btn-outline-secondary" href="{{ route($isTwentySeven ? 'tracking.27-month-check' : 'tracking.termly-tracking') }}">Back</a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger validation-summary">
            <strong>Please check the review before saving.</strong>
            <ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ $review ? route('tracking.reviews.update', $review) : route('tracking.reviews.store') }}">
        @csrf
        @if($review) @method('PUT') @endif
        <input type="hidden" name="review_type" value="{{ $type }}">

        <div class="review-top mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-lg-4">
                    <div class="review-profile">
                        @if($selectedChild?->photo_path)
                            <img class="review-avatar" src="{{ \App\Support\Uploads::url($selectedChild->photo_path) }}" alt="{{ $selectedChild->name }}">
                        @else
                            <div class="review-avatar"><i class="fa-solid fa-child-reaching"></i></div>
                        @endif
                        <div class="flex-grow-1">
                            <label class="form-label fw-semibold">Child <span class="required-dot">*</span></label>
                            @if($review)<input type="hidden" name="child_id" value="{{ $review->child_id }}">@endif
                            <select id="review-child-selector" class="form-select @error('child_id') is-invalid @enderror" name="{{ $review ? '' : 'child_id' }}" required @disabled($review)>
                                <option value="">Choose child</option>
                                @foreach($children as $option)
                                    <option value="{{ $option->id }}" data-dob="{{ optional($option->date_of_birth)->format('d/m/Y') }}" data-room="{{ $option->room?->name ?? 'Not assigned' }}" data-age="{{ $option->date_of_birth ? (int)$option->date_of_birth->diffInMonths(now()).' months' : 'DOB required' }}" @selected($selectedChildId === $option->id)>{{ $option->name }}</option>
                                @endforeach
                            </select>
                            @if($review)<div class="field-hint">The child is locked once a review has been saved.</div>@endif
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-2"><label class="form-label fw-semibold">Date of birth</label><input id="review-child-dob" class="form-control" value="{{ optional($selectedChild?->date_of_birth)->format('d/m/Y') ?: 'Not recorded' }}" readonly></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label fw-semibold">Room</label><input id="review-child-room" class="form-control" value="{{ $selectedChild?->room?->name ?? 'Not assigned' }}" readonly></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label fw-semibold">Review date <span class="required-dot">*</span></label><input class="form-control" type="date" name="review_date" value="{{ old('review_date', optional($review?->review_date)->format('Y-m-d') ?? now()->toDateString()) }}" required></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label fw-semibold">Next review due</label><input class="form-control" type="date" name="next_review_due" value="{{ old('next_review_due', optional($review?->next_review_due)->format('Y-m-d')) }}"></div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Key person</label>
                    <select class="form-select" name="key_person_id"><option value="">Choose key person</option>@foreach($staff as $person)<option value="{{ $person->id }}" @selected((int) old('key_person_id', $review?->key_person_id) === $person->id)>{{ $person->name }}</option>@endforeach</select>
                </div>
                @if(!$isTwentySeven)
                    <div class="col-md-6"><label class="form-label fw-semibold">Term <span class="required-dot">*</span></label><input class="form-control" name="term" value="{{ old('term', $review?->term ?? $defaultTerm) }}" maxlength="100" required></div>
                @else
                    <div class="col-md-3"><label class="form-label fw-semibold">Current age</label><input id="review-child-age" class="form-control" value="{{ $selectedChild?->date_of_birth ? (int) $selectedChild->date_of_birth->diffInMonths(now()).' months' : 'DOB required' }}" readonly></div>
                    <div class="col-md-3"><label class="form-label fw-semibold">Parent/carer contributor</label><input class="form-control" name="review_data[metadata][parent_carer_name]" value="{{ data_get($reviewValues, 'metadata.parent_carer_name', $selectedChild?->parent_name) }}"></div>
                    <div class="col-md-3"><label class="form-label fw-semibold">Provided to parent on</label><input class="form-control" type="date" name="provided_to_parent_on" value="{{ old('provided_to_parent_on', optional($review?->provided_to_parent_on)->format('Y-m-d')) }}"></div>
                    <div class="col-md-3"><label class="form-label fw-semibold">Completed by</label><input class="form-control" value="{{ $review?->reviewer?->name ?? auth()->user()->name }}" readonly></div>
                @endif
            </div>
        </div>

        @if(!$isTwentySeven)
            <div class="alert alert-light border d-flex gap-2 align-items-start"><i class="fa-solid fa-circle-info text-primary mt-1"></i><div>Select one assessment level for every criterion. Drafts can be saved before all 16 are complete; <strong>Complete Review</strong> requires every choice.</div></div>
            <div class="d-grid gap-3">
                @foreach($termlyAreas as $areaKey => $area)
                    <section class="tracker-card">
                        <div class="tracker-heading {{ $area['tone'] }}"><i class="{{ $area['icon'] }} me-2"></i>{{ $area['number'] }}. {{ $area['label'] }}</div>
                        @foreach($area['criteria'] as $criterionKey => $criterionLabel)
                            <div class="criterion-row">
                                <div class="criterion-label fw-semibold">{{ $criterionLabel }}</div>
                                @foreach($assessmentStatuses as $statusKey => $statusLabel)
                                    <div class="status-choice status-{{ $statusKey }}">
                                        <label><input type="radio" name="assessment_data[{{ $areaKey }}][{{ $criterionKey }}]" value="{{ $statusKey }}" @checked(data_get($assessment, "$areaKey.$criterionKey") === $statusKey)> {{ $statusLabel }}</label>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                        <div class="area-notes"><label class="form-label small fw-semibold">Area notes</label><textarea class="form-control" rows="2" name="assessment_data[{{ $areaKey }}][notes]" placeholder="Optional evidence or context…">{{ data_get($assessment, "$areaKey.notes") }}</textarea></div>
                    </section>
                @endforeach
            </div>

            <div class="section-card mt-4">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-semibold">Strengths and achievements</label><textarea class="form-control" name="strengths" rows="5" placeholder="What is going well?">{{ old('strengths', $review?->strengths) }}</textarea></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Next steps</label><textarea class="form-control" name="development_needs" rows="5" placeholder="What will practitioners and family support next?">{{ old('development_needs', $review?->development_needs) }}</textarea></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Completed by</label><input class="form-control" value="{{ $review?->reviewer?->name ?? auth()->user()->name }}" readonly></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Parent comments</label><textarea class="form-control" name="parent_comments" rows="2">{{ old('parent_comments', $review?->parent_comments) }}</textarea></div>
                </div>
            </div>
        @else
            <div class="alert alert-success border-0 mb-4"><strong>When to complete:</strong> ideally when the child is 27 months old and no later than 35 months. Work with the parent/carer and use observations from everyday play.</div>
            <div class="row g-4 mb-4">
                <div class="col-lg-8 d-grid gap-3">
                    @foreach($twentySevenSections as $sectionKey => $section)
                        <section class="review-section">
                            <div class="review-section-head"><span class="review-number">{{ $section['number'] }}</span><strong>{{ $section['label'] }}</strong><div class="small text-muted ms-5">{{ $section['hint'] }}</div></div>
                            <div class="p-3">
                                <label class="form-label fw-semibold">Practitioner observations <span class="required-dot">*</span></label>
                                <textarea class="form-control" rows="5" name="review_data[{{ $sectionKey }}][practitioner]" placeholder="Write a warm, factual summary with examples…">{{ data_get($reviewValues, "$sectionKey.practitioner") }}</textarea>
                                @if($section['parent_voice'])
                                    <div class="parent-voice mt-3"><label class="form-label fw-semibold"><i class="fa-regular fa-comments me-1"></i> Parent voice</label><textarea class="form-control" rows="3" name="review_data[{{ $sectionKey }}][parent_voice]" placeholder="What has the parent/carer noticed at home?">{{ data_get($reviewValues, "$sectionKey.parent_voice") }}</textarea></div>
                                @endif
                            </div>
                        </section>
                    @endforeach
                </div>
                <aside class="col-lg-4">
                    <div class="section-card sticky-lg-top" style="top:20px">
                        <h2 class="h5 fw-bold">My portrait at two</h2>
                        <p class="text-muted small">Add a recent child photo for the review document.</p>
                        <div class="photo-frame mb-3">
                            @if($review?->photo_path)<img src="{{ \App\Support\Uploads::url($review->photo_path) }}" alt="Review photo">
                            @elseif($selectedChild?->photo_path)<img src="{{ \App\Support\Uploads::url($selectedChild->photo_path) }}" alt="{{ $selectedChild->name }}">
                            @else<div class="text-center text-muted"><i class="fa-regular fa-image fa-2x mb-2"></i><br>No photo selected</div>@endif
                        </div>
                        <input class="form-control" type="file" name="review_photo" accept="image/*,.heic,.heif">
                        <div class="field-hint">JPG, PNG, WEBP, HEIC; maximum 10MB.</div>
                        @if($review?->photo_path)<label class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_photo" value="1"> <span class="form-check-label">Remove saved review photo</span></label>@endif
                    </div>
                </aside>
            </div>

            <section class="section-card mb-4">
                <h2 class="h5 fw-bold">7. Agreed actions</h2>
                <p class="text-muted">Record practical next steps agreed with the family.</p>
                <div class="row g-3"><div class="col-md-6"><label class="form-label fw-semibold">Setting <span class="required-dot">*</span></label><textarea class="form-control" rows="5" name="review_data[metadata][setting_actions]">{{ data_get($reviewValues, 'metadata.setting_actions') }}</textarea></div><div class="col-md-6"><label class="form-label fw-semibold">Parent / Carer <span class="required-dot">*</span></label><textarea class="form-control" rows="5" name="review_data[metadata][parent_actions]">{{ data_get($reviewValues, 'metadata.parent_actions') }}</textarea></div></div>
            </section>
            <section class="section-card mb-4"><label class="form-label fw-semibold">Final parent/carer comments</label><textarea class="form-control" rows="4" name="parent_comments">{{ old('parent_comments', $review?->parent_comments) }}</textarea></section>
        @endif

        <div class="review-actions mt-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="text-muted small">Current status: <strong>{{ ucfirst(str_replace('_', ' ', $savedStatus)) }}</strong></span>
                <div class="d-flex flex-wrap gap-2">
                    @if($review)<a class="btn btn-outline-secondary" href="{{ route('tracking.reviews.download', $review) }}"><i class="fa-solid fa-print me-1"></i> Print PDF</a>@endif
                    {{-- Save & Print PDF: saves (keeps the current status, draft for a new review) then downloads the PDF. --}}
                    <input type="hidden" name="after_save" value="">
                    <button class="btn btn-outline-secondary" type="submit" name="status" value="{{ $review?->status ?? 'draft' }}" onclick="this.form.elements['after_save'].value='print'"><i class="fa-solid fa-file-pdf me-1"></i> Save &amp; Print PDF</button>
                    <button class="btn btn-outline-primary" type="submit" name="status" value="draft"><i class="fa-regular fa-floppy-disk me-1"></i> Save Draft</button>
                    <button class="btn btn-primary" type="submit" name="status" value="completed"><i class="fa-solid fa-check me-1"></i> Complete Review</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const childSelect = document.getElementById('review-child-selector');
    if (!childSelect || childSelect.disabled) return;
    childSelect.addEventListener('change', function () {
        const option = this.options[this.selectedIndex];
        const dob = document.getElementById('review-child-dob');
        const room = document.getElementById('review-child-room');
        const age = document.getElementById('review-child-age');
        if (dob) dob.value = option?.dataset.dob || 'Not recorded';
        if (room) room.value = option?.dataset.room || 'Not assigned';
        if (age) age.value = option?.dataset.age || 'DOB required';
    });
});
</script>
@endpush
