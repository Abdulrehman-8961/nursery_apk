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

        <div class="d-flex flex-column gap-2 mb-3">
            @forelse ($messages as $message)
                <div class="p-2 px-3 rounded-3 {{ $message->from_parent ? 'bg-light border align-self-start' : 'text-white align-self-end' }}"
                    style="max-width: 85%; white-space: pre-line; {{ $message->from_parent ? '' : 'background: var(--bs-primary, #106e69);' }}">{{ $message->body }}<div class="small mt-1" style="opacity: .75; white-space: normal">
                        {{ $message->user?->name ?? ($message->from_parent ? __('Parent') : __('Nursery')) }} · {{ $message->created_at->timezone($child->nursery?->timezone ?? config('app.timezone'))->format('d/m/Y H:i') }}
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">{{ __('No messages yet.') }}</p>
            @endforelse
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
