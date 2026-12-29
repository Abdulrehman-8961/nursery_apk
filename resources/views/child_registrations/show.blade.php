@extends('layouts.app')

@section('page_heading', __('Review registration'))

@section('content')
@php
    $yesNo = fn ($value) => $value ? __('Yes') : __('No');
    $sessions = collect([
        'booking_full_day' => __('Full day'),
        'booking_morning' => __('Morning'),
        'booking_afternoon' => __('Afternoon'),
    ])->filter(fn ($label, $key) => $child->{$key})
        ->map(fn ($label, $key) => $label . ': ' . collect((array) $child->{$key . '_days'})->map(fn ($d) => ucfirst($d))->join(', '))
        ->values();
    $documents = $child->requiredItems->sum(fn ($item) => $item->files->count());
    $rows = fn (array $pairs) => collect($pairs)->filter(fn ($value) => filled($value));
    $photo = $child->photoUrl();
@endphp
<div class="container">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('child-registrations.index') }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>{{ __('New child registrations') }}</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="section-card mb-3">
                <div class="d-flex align-items-center gap-3 mb-3">
                    @if ($photo)
                        <img src="{{ $photo }}" alt="" class="rounded-circle" style="width:64px;height:64px;object-fit:cover">
                    @else
                        <span class="rounded-circle d-inline-grid bg-light fw-bold fs-4 text-secondary" style="width:64px;height:64px;place-items:center">{{ $child->initials }}</span>
                    @endif
                    <div class="min-w-0">
                        <h2 class="section-title mb-1">{{ $child->name }}</h2>
                        <span class="badge bg-warning text-dark">{{ __('Waiting for approval') }}</span>
                        @if ($child->parent_form_submitted_at)
                            <span class="badge bg-success">{{ __('Full form filled in :date', ['date' => $child->parent_form_submitted_at->format('d/m/Y')]) }}</span>
                        @else
                            <span class="badge bg-secondary">{{ __('Full form not filled in yet') }}</span>
                        @endif
                    </div>
                </div>

                @foreach ([
                    __('Child') => [
                        __('Date of birth') => $child->date_of_birth?->format('d/m/Y'),
                        __('Gender') => $child->gender ? ucfirst($child->gender) : null,
                        __('Country of birth') => $child->country_of_birth,
                        __('First language') => $child->first_language,
                        __('Second language') => $child->second_language,
                        __('Wants to start') => $child->booking_period_from ? \Carbon\Carbon::parse($child->booking_period_from)->format('d/m/Y') : null,
                        __('Sessions asked for') => $sessions->join(' · '),
                    ],
                    __('Parent / carer') => [
                        __('Name') => trim(($child->parent_title ? $child->parent_title . ' ' : '') . $child->parent_name),
                        __('Relationship') => $child->parent_relationship,
                        __('Email') => $child->parent_email,
                        __('Phone') => $child->parent_phone,
                        __('Address') => $child->parent_address,
                    ],
                    __('Emergency contact and collection') => [
                        __('Emergency contact') => trim($child->emergency_contact_name . ($child->emergency_contact_phone ? ' · ' . $child->emergency_contact_phone : '')),
                        __('Who collects') => trim($child->collection_name . ($child->collection_relationship ? ' (' . $child->collection_relationship . ')' : '') . ($child->collection_phone ? ' · ' . $child->collection_phone : '')),
                    ],
                    __('Health') => [
                        __('Immunised') => $child->parent_form_submitted_at ? $yesNo($child->is_immunised) : null,
                        __('Allergies') => $child->parent_form_submitted_at ? $yesNo($child->has_allergies) : null,
                        __('Anaphylaxis risk') => $child->anaphylaxis_risk ? __('Yes') : null,
                        __('Medical conditions') => $child->parent_form_submitted_at ? $yesNo($child->has_medical_conditions) : null,
                        __('Dietary needs') => $child->parent_form_submitted_at ? $yesNo($child->has_dietary_restrictions) : null,
                        __('Medical notes') => $child->medical_notes,
                        __('GP / doctor') => $child->doctors->map(fn ($d) => trim($d->name . ($d->phone ? ' · ' . $d->phone : '')))->filter()->join('; '),
                    ],
                    __('Other') => [
                        __('Documents uploaded') => $documents ? (string) $documents : null,
                        __('Anything else') => $child->child_additional_info,
                    ],
                ] as $section => $pairs)
                    @php
                        $filled = $rows($pairs);
                    @endphp
                    @if ($filled->isNotEmpty())
                        <h3 class="h6 text-uppercase text-muted small fw-bold mt-3 mb-2">{{ $section }}</h3>
                        <dl class="row mb-0 small">
                            @foreach ($filled as $label => $value)
                                <dt class="col-sm-4 text-muted fw-semibold">{{ $label }}</dt>
                                <dd class="col-sm-8 {{ $label === __('Anaphylaxis risk') ? 'text-danger fw-bold' : '' }}" style="white-space: pre-line">{{ $value }}</dd>
                            @endforeach
                        </dl>
                    @endif
                @endforeach

                <div class="border-top pt-3 mt-3 d-flex flex-wrap gap-2 align-items-center">
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('parent.children.edit', $child->parent_form_token) }}" target="_blank" rel="noopener">
                        <i class="fa-regular fa-file-lines me-1" aria-hidden="true"></i>{{ __('Open the full form') }}
                    </a>
                    <span class="small text-muted">{{ __('Shows everything the parent entered, including photos and documents.') }}</span>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <form method="POST" action="{{ route('child-registrations.approve', $child->id) }}" class="section-card mb-3">
                @csrf
                <h2 class="section-title h6">{{ __('Approve') }}</h2>
                <p class="small text-muted">{{ __('The child joins this room and appears on your registers, ratios and invoices.') }}</p>
                <div class="mb-3">
                    <label class="form-label" for="regRoom">{{ __('Room') }}</label>
                    <select id="regRoom" name="room_id" class="form-select" required>
                        <option value="">{{ __('Choose a room') }}</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->name }}</option>
                        @endforeach
                    </select>
                    @if ($rooms->isEmpty())
                        <div class="form-text text-danger">{{ __('Add a room in Settings > Rooms first.') }}</div>
                    @endif
                </div>
                <div class="mb-3">
                    <label class="form-label" for="regStart">{{ __('Start date') }}</label>
                    <input id="regStart" type="date" name="start_date" class="form-control" value="{{ old('start_date', $child->booking_period_from ? \Carbon\Carbon::parse($child->booking_period_from)->toDateString() : '') }}">
                </div>
                @if ($child->parent_email)
                    <div class="form-check mb-3">
                        <input type="hidden" name="invite_parent" value="0">
                        <input class="form-check-input" type="checkbox" id="regInvite" name="invite_parent" value="1" checked>
                        <label class="form-check-label small" for="regInvite">{{ __('Invite :email to the family area (parent login)', ['email' => $child->parent_email]) }}</label>
                    </div>
                @endif
                <button class="btn btn-primary w-100" type="submit"><i class="fa-solid fa-check me-1" aria-hidden="true"></i>{{ __('Approve and add child') }}</button>
            </form>

            <form method="POST" action="{{ route('child-registrations.destroy', $child->id) }}" class="section-card"
                data-confirm="{{ __('Reject and delete :name\'s registration? The details and uploaded files are deleted. This cannot be undone.', ['name' => $child->name]) }}" onsubmit="return confirm(this.dataset.confirm)">
                @csrf @method('DELETE')
                <h2 class="section-title h6">{{ __('Reject') }}</h2>
                <p class="small text-muted">{{ __('For a duplicate or a registration you cannot accept. The details and files are deleted.') }}</p>
                <button class="btn btn-outline-danger w-100" type="submit">{{ __('Reject and delete') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
