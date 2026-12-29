{{-- The conversation on the nursery's side. Fetched again by partials/live_chat. --}}
<div class="d-flex flex-column gap-2 mb-3" data-last-id="{{ $messages->last()?->id }}">
    @forelse ($messages as $message)
        <div class="p-2 px-3 rounded-3 {{ $message->from_parent ? 'bg-light border align-self-start' : 'text-white align-self-end' }}"
            style="max-width: 85%; white-space: pre-line; {{ $message->from_parent ? '' : 'background: var(--bs-primary, #106e69);' }}">{{ $message->body }}<div class="small mt-1" style="opacity: .75; white-space: normal">
                {{ $message->user?->name ?? ($message->from_parent ? __('Parent') : __('Nursery')) }} · {{ $message->created_at->timezone($child->nursery?->timezone ?? config('app.timezone'))->format('d/m/Y H:i') }}</div></div>
    @empty
        <p class="text-muted mb-0">{{ __('No messages yet.') }}</p>
    @endforelse
</div>
