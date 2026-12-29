@php
    $currentRole = ucwords(str_replace('_', ' ', (string) ($currentUser->role ?? 'user')));
@endphp

<div class="alert alert-warning d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-3" role="status">
    <div>
        <div class="fw-semibold">{{ __('Local mode impersonation is active.') }}</div>
        <div class="small">
            You are signed in as {{ $currentUser->name }} ({{ $currentRole }}). Use the button to return to {{ $impersonator->name }}.
        </div>
    </div>
    <form method="POST" action="{{ route('impersonation.stop') }}" class="m-0">
        @csrf
        <button type="submit" class="btn btn-sm btn-dark">{{ __('Back to my account') }}</button>
    </form>
</div>
