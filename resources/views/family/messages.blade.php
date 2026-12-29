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
        @if ($messages->isEmpty())
            <div class="fam-empty py-4">
                <div class="fam-empty-icon"><i class="fa-regular fa-comment-dots" aria-hidden="true"></i></div>
                <strong>{{ __('No messages yet') }}</strong>
                {{ __('Write to the nursery below, for example who is collecting today.') }}
            </div>
        @else
            <div class="fam-chat" id="famChat">
                @foreach ($messages as $message)
                    <div class="fam-msg {{ $message->from_parent ? 'me' : 'them' }}">
                        <div class="fam-bubble">{{ $message->body }}</div>
                        <div class="fam-msg-meta">{{ $message->from_parent ? ($message->user?->name ?? __('You')) : ($message->user?->name ? $message->user->name . ' · ' . __('Nursery') : __('Nursery')) }} · {{ $message->created_at->timezone($child->nursery?->timezone ?? config('app.timezone'))->format('d/m/Y g:i A') }}</div>
                    </div>
                @endforeach
            </div>
        @endif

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
    <script>
        (() => {
            const chat = document.getElementById('famChat');
            if (chat) chat.scrollTop = chat.scrollHeight;
        })();
    </script>
@endpush
