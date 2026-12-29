@extends('layouts.app')

@section('page_heading', __('Messages: :name', ['name' => $child->name]))

@section('content')
<div class="container" style="max-width: 860px">
    <div class="section-card">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ __('Messages with :name\'s parents', ['name' => $child->name]) }}</h2>
                <p class="section-subtitle mb-0">
                    @if ($child->parents->isEmpty())
                        {{ __('No parent account yet. Invite a parent from Edit child > Parent access.') }}
                    @else
                        {{ __('Parents: :names', ['names' => $child->parents->pluck('name')->join(', ')]) }}
                    @endif
                </p>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('parent-messages.index') }}">{{ __('All messages') }}</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('children.edit', $child) }}#parent-access">{{ __('Parent access') }}</a>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div data-live-chat="{{ route('parent-messages.show', ['child' => $child, 'live' => 1]) }}" aria-live="polite">
            @include('parent_messages._messages')
        </div>

        <form method="POST" action="{{ route('parent-messages.reply', $child) }}">
            @csrf
            <label class="form-label fw-semibold" for="parentReply">{{ __('Reply to the parents') }}</label>
            <textarea id="parentReply" name="body" rows="3" maxlength="2000" class="form-control mb-2" required>{{ old('body') }}</textarea>
            <button class="btn btn-primary" type="submit">{{ __('Send') }}</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    @include('partials.live_chat')
@endpush
