{{-- Parent login (section 8): who can see this child in the family area, and invitations. --}}
@php
    $linkedParents = $child->parents()->orderBy('name')->get(['users.id', 'users.name', 'users.email']);
    $pendingInvites = $child->parentInvitations()->whereNull('accepted_at')->where('expires_at', '>', now())->latest()->get();
@endphp
<div class="section-card mt-3" id="parent-access">
    <div class="section-header align-items-start">
        <div>
            <h2 class="section-title">{{ __('Parent access') }}</h2>
            <p class="section-subtitle mb-0">{{ __('Parents see :name\'s day, photos, messages, permissions and invoices on the website and in the app. Staff-only entries and private notes are never shown.', ['name' => $child->name]) }}</p>
        </div>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('parent-messages.show', $child) }}">{{ __('Messages with parents') }}</a>
    </div>

    {{-- Invite/remove come back here (#parent-access), so their message shows in this card. --}}
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @error('parent_email')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="row g-3">
        <div class="col-lg-6">
            <h3 class="h6">{{ __('Can see this child') }}</h3>
            @forelse ($linkedParents as $linked)
                <div class="d-flex align-items-center gap-2 border-bottom py-2">
                    <div style="min-width: 0">
                        <div class="fw-semibold">{{ $linked->name }}</div>
                        <div class="small text-muted text-truncate">{{ $linked->email }}</div>
                    </div>
                    <form method="POST" action="{{ route('children.parents.remove', [$child, $linked->id]) }}" class="ms-auto"
                        data-confirm="{{ __('Remove :name\'s access to :child?', ['name' => $linked->name, 'child' => $child->name]) }}" onsubmit="return confirm(this.dataset.confirm)">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-link text-danger" type="submit">{{ __('Remove') }}</button>
                    </form>
                </div>
            @empty
                <p class="text-muted small mb-0">{{ __('No parent accounts yet.') }}</p>
            @endforelse
            @foreach ($pendingInvites as $invite)
                <div class="small text-muted mt-2">
                    <i class="fa-regular fa-envelope me-1" aria-hidden="true"></i>{{ __('Invited :email on :date (not accepted yet)', ['email' => $invite->email, 'date' => $invite->created_at->format('d/m/Y')]) }}
                </div>
            @endforeach
        </div>
        <div class="col-lg-6">
            <h3 class="h6">{{ __('Invite a parent') }}</h3>
            <form method="POST" action="{{ route('children.parents.invite', $child) }}" class="d-flex flex-wrap gap-2">
                @csrf
                <input type="email" name="email" class="form-control" style="max-width: 320px" required maxlength="191"
                    value="{{ old('email', $child->parent_email) }}" placeholder="{{ __('parent@example.com') }}" aria-label="{{ __('Parent email') }}">
                <button class="btn btn-primary" type="submit">{{ __('Send invitation') }}</button>
            </form>
            <div class="field-hint mt-1">{{ __('They get an email link to set a password. A second parent can be invited with their own email.') }}</div>
        </div>
    </div>
</div>
