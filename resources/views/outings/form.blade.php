@extends('layouts.app')
@section('page_heading', $outing ? $outing->title : 'Create outing')
@section('content')
@php
    $selectedChildren = collect(old('children', $outing?->children->pluck('id')->all() ?? []));
    $card = old('card_details', $outing?->card_details ?? []);
    $checks = old('checklist', $outing?->checklist ?? []);
    $tabs = ['details' => 'Details', 'register' => 'Register', 'cards' => 'Cards', 'risk' => 'Risk', 'checklist' => 'Checklist'];
    $activeTab = array_key_exists(request('tab'), $tabs) ? request('tab') : 'details';
@endphp
<div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a class="btn btn-outline-primary" href="{{ route('outings.index') }}">Back to outings</a>
        @if ($outing)
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-secondary" href="{{ route('outings.register.download', $outing) }}">Print register</a>
                <a class="btn btn-outline-secondary" href="{{ route('outings.card.download', $outing) }}">Print cards</a>
            </div>
        @endif
    </div>

    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <form class="section-card" method="POST" action="{{ $outing ? route('outings.update', $outing) : route('outings.store') }}" data-outing-form>
        @csrf
        @if ($outing) @method('PUT') @endif
        <input type="hidden" name="tab" value="{{ $activeTab }}" data-outing-tab-input>

        <ul class="nav nav-tabs mb-3" role="tablist" data-outing-tabs>
            @foreach ($tabs as $key => $label)
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $activeTab === $key ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#outing-tab-{{ $key }}" data-tab="{{ $key }}" role="tab">{{ $label }}</button>
                </li>
            @endforeach
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade {{ $activeTab === 'details' ? 'show active' : '' }}" id="outing-tab-details" role="tabpanel">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Title</label><input class="form-control" name="title" value="{{ old('title', $outing?->title) }}" required></div>
                    <div class="col-md-3"><label class="form-label">Date</label><input class="form-control" type="date" name="outing_date" value="{{ old('outing_date', optional($outing?->outing_date)->format('Y-m-d') ?? now()->toDateString()) }}" required></div>
                    <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" name="status">@foreach (['planned', 'in_progress', 'completed', 'cancelled'] as $value)<option value="{{ $value }}" @selected(old('status', $outing?->status ?? 'planned') === $value)>{{ str_replace('_', ' ', ucfirst($value)) }}</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="form-label">Departure</label><input class="form-control" type="time" name="departure_time" value="{{ old('departure_time', $outing?->departure_time ? substr($outing->departure_time, 0, 5) : '') }}"></div>
                    <div class="col-md-3"><label class="form-label">Return</label><input class="form-control" type="time" name="return_time" value="{{ old('return_time', $outing?->return_time ? substr($outing->return_time, 0, 5) : '') }}"></div>
                    <div class="col-md-6"><label class="form-label">Location</label><input class="form-control" name="location" value="{{ old('location', $outing?->location) }}"></div>
                    <div class="col-md-4"><label class="form-label">Staff in charge</label><select class="form-select" name="staff_in_charge_id"><option value="">Choose staff</option>@foreach ($staff as $member)<option value="{{ $member->id }}" @selected((int) old('staff_in_charge_id', $outing?->staff_in_charge_id) === $member->id)>{{ $member->name }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Contact phone</label><input class="form-control" name="phone" value="{{ old('phone', $outing?->phone) }}"></div>
                    <div class="col-md-4"><label class="form-label">Emergency contact</label><input class="form-control" name="emergency_contact" value="{{ old('emergency_contact', $outing?->emergency_contact) }}"></div>
                </div>
            </div>

            <div class="tab-pane fade {{ $activeTab === 'register' ? 'show active' : '' }}" id="outing-tab-register" role="tabpanel">
                <p class="section-subtitle">Tick the children going on this outing. The printed register includes their emergency details.</p>
                <div class="row g-2">
                    @forelse ($children as $child)
                        @php $missingCardFields = $child->outingCardMissingFields(); @endphp
                        <div class="col-md-4">
                            <div class="form-check border rounded p-3 h-100">
                                <input class="form-check-input ms-0 me-2" id="outing-child-{{ $child->id }}" type="checkbox" name="children[]" value="{{ $child->id }}" @checked($selectedChildren->contains($child->id))>
                                <label class="form-check-label" for="outing-child-{{ $child->id }}"><strong>{{ $child->name }}</strong> <small class="text-muted">({{ $child->room?->name ?? 'No room' }})</small></label>
                                <div class="mt-2">
                                    @if ($missingCardFields === [])
                                        <span class="badge bg-success">Emergency card ready</span>
                                    @else
                                        <span class="badge bg-warning text-dark">{{ count($missingCardFields) }} field(s) to review</span>
                                        <div class="small text-muted mt-1">{{ implode(', ', $missingCardFields) }}</div>
                                        <a class="small" href="{{ route('children.edit', $child) }}">Update child profile</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-muted">No children yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="tab-pane fade {{ $activeTab === 'cards' ? 'show active' : '' }}" id="outing-tab-cards" role="tabpanel">
                <div class="alert alert-info">A child's card is ready when their address, telephone, date of birth, GP and signed emergency-treatment permission are recorded.</div>
                <div class="row g-3">
                    @foreach (['group_leader' => 'Group leader / meeting point', 'transport' => 'Transport arrangements', 'route' => 'Route and headcount points', 'first_aid' => 'First-aid arrangements', 'supplies' => 'Food, water and supplies', 'special_instructions' => 'Special instructions'] as $key => $label)
                        <div class="col-md-6"><label class="form-label">{{ $label }}</label><textarea class="form-control" rows="3" name="card_details[{{ $key }}]">{{ data_get($card, $key) }}</textarea></div>
                    @endforeach
                </div>
            </div>

            <div class="tab-pane fade {{ $activeTab === 'risk' ? 'show active' : '' }}" id="outing-tab-risk" role="tabpanel">
                <label class="form-label">Linked risk assessment</label>
                <select class="form-select" name="risk_assessment_item_id">
                    <option value="">Choose active outing risk item</option>
                    @foreach ($riskItems as $item)<option value="{{ $item->id }}" @selected((int) old('risk_assessment_item_id', $outing?->risk_assessment_item_id) === $item->id)>{{ $item->title }}</option>@endforeach
                </select>
                <div class="form-text">Outing risk items are risk assessment items with "outing", "trip" or "walk" in their name or area.</div>
                <a class="btn btn-outline-primary btn-sm mt-3" href="{{ route('risk-assessment.index') }}">Open risk assessments</a>
            </div>

            <div class="tab-pane fade {{ $activeTab === 'checklist' ? 'show active' : '' }}" id="outing-tab-checklist" role="tabpanel">
                <div class="row g-2">
                    @foreach ($checklistLabels as $key => $label)
                        <div class="col-md-6"><input type="hidden" name="checklist[{{ $key }}]" value="0"><label class="form-check border rounded p-3"><input class="form-check-input" type="checkbox" name="checklist[{{ $key }}]" value="1" @checked((bool) data_get($checks, $key, false))><span class="form-check-label">{{ $label }}</span></label></div>
                    @endforeach
                </div>
                <div class="mt-3"><label class="form-label">Notes</label><textarea class="form-control" name="notes" rows="4">{{ old('notes', $outing?->notes) }}</textarea></div>
            </div>
        </div>

        <button class="btn btn-primary mt-3">Save outing</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-outing-tabs] [data-tab]').forEach((button) => {
        button.addEventListener('shown.bs.tab', () => {
            document.querySelector('[data-outing-tab-input]').value = button.dataset.tab;
        });
    });
</script>
@endpush
