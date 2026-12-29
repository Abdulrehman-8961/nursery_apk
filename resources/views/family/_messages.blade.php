{{-- The conversation on the parent's Messages page. Fetched again by partials/live_chat. --}}
@if ($messages->isEmpty())
    <div class="fam-empty py-4">
        <div class="fam-empty-icon"><i class="fa-regular fa-comment-dots" aria-hidden="true"></i></div>
        <strong>{{ __('No messages yet') }}</strong>
        {{ __('Write to the nursery below, for example who is collecting today.') }}
    </div>
@else
    <div class="fam-chat" data-live-chat-scroll data-last-id="{{ $messages->last()->id }}">
        @foreach ($messages as $message)
            <div class="fam-msg {{ $message->from_parent ? 'me' : 'them' }}">
                <div class="fam-bubble">{{ $message->body }}</div>
                <div class="fam-msg-meta">{{ $message->from_parent ? ($message->user?->name ?? __('You')) : ($message->user?->name ? $message->user->name . ' · ' . __('Nursery') : __('Nursery')) }} · {{ $message->created_at->timezone($child->nursery?->timezone ?? config('app.timezone'))->format('d/m/Y g:i A') }}</div>
            </div>
        @endforeach
    </div>
@endif
