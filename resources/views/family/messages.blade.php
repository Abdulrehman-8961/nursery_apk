@extends('layouts.family')

@section('title', __('Messages'))

@section('content')
    <div class="fam-section-head">
        <div>
            <h2 class="fam-title">{{ __('Messages') }}</h2>
            <p class="fam-subtitle">{{ __('Talk to the nursery team about :name. For anything urgent, please phone the nursery.', ['name' => $child->name]) }}</p>
        </div>
    </div>

    <div class="fam-card">
        <div data-live-chat="{{ route('family.messages', ['child' => $child->id, 'live' => 1]) }}" aria-live="polite">
            @include('family._messages')
        </div>

        <form method="POST" action="{{ route('family.messages.store') }}" class="fam-composer border-top pt-3 mt-3">
            @csrf
            <input type="hidden" name="child_id" value="{{ $child->id }}">
            <label class="visually-hidden" for="famMessage">{{ __('Message to the nursery') }}</label>
            <textarea id="famMessage" name="body" rows="2" maxlength="2000" class="form-control" required placeholder="{{ __('Write a message… e.g. Grandma will collect today at 4pm.') }}">{{ old('body') }}</textarea>
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-paper-plane me-1" aria-hidden="true"></i>{{ __('Send') }}</button>
        </form>
    </div>
@endsection

@push('scripts')
    @include('partials.live_chat')
@endpush
