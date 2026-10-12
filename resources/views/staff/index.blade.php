@extends('layouts.app')

@section('page_heading', 'Staff')

@section('content')
<div class="container">
    <div class="page-hero">
        
        <div>
            <span class="hero-tag">Staff</span>
            <h1 class="display-6 fw-bold mb-2">Staff members</h1>
            <p class="text-muted mb-0">Invite staff and manage room assignments.</p>
        </div>
        @if ($canManageStaff)
            <div class="d-flex gap-2">
                <a class="btn btn-outline-primary btn-lg" href="{{ route('staff.create') }}">Add in office</a>
                <button class="btn btn-primary btn-lg" type="button" data-bs-toggle="modal" data-bs-target="#inviteStaffModal">Invite staff</button>
            </div>
        @endif
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    <div class="row">
        <div class="col-12">
            <div class="text-right mb-3" style="text-align: right"><a class="btn btn-outline-primary" href="{{ route('staff.create') }}">Direct entry</a></div>
        </div>
    </div>
    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Active staff</h2>
                <p class="section-subtitle">Staff members linked to {{ $nursery->name }}.</p>
            </div>
        </div>

        @if ($staff->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No staff yet.</p>
                <span class="text-muted small">Invite staff to start building your team.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Rooms</th>
                            <th>DBS</th>
                            <th>Training</th>
                            @if ($canManageStaff)
                                <th>Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            <tr>
                                <td>{{ $member->name }}</td>
                                <td>{{ $member->email }}</td>
                                <td>
                                    @if ($member->rooms->isEmpty())
                                        <span class="text-muted">No rooms</span>
                                    @else
                                        {{ $member->rooms->pluck('name')->join(', ') }}
                                    @endif
                                </td>
                                <td>{{ optional($member->dbs_expiry_date)->format('M d, Y') ?? '—' }}</td>
                                <td>{{ optional($member->training_certificate_expiry_date)->format('M d, Y') ?? '—' }}</td>
                                @if ($canManageStaff)
                                    <td>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('staff.edit', $member) }}">Edit</a>
                                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.documents.index', $member) }}">Documents</a>
                                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.contract', $member) }}">Agreement</a>
                                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.references', $member) }}">References</a>
                                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.profile.download', $member) }}">Print</a>
                                        <form method="POST" action="{{ route('staff.delete', $member) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this staff member? This may also remove linked records.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm border-danger">Delete</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($canManageStaff)
        <div class="section-card mt-4">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Pending invitations</h2>
                    <p class="section-subtitle">Invites waiting for acceptance.</p>
                </div>
            </div>
            @if ($pendingInvites->isEmpty())
                <div class="placeholder-box">
                    <p class="mb-2">No pending invites.</p>
                    <span class="text-muted small">Send an invite to add new staff.</span>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Email</th>
                                <th>Rooms</th>
                                <th>Sent</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingInvites as $invite)
                                <tr>
                                    <td>{{ $invite->email }}</td>
                                    <td>
                                        @if (empty($invite->rooms))
                                            <span class="text-muted">No rooms</span>
                                        @else
                                            {{ collect($invite->rooms)->map(function ($roomId) use ($rooms) {
                                                return optional($rooms->firstWhere('id', $roomId))->name;
                                            })->filter()->join(', ') }}
                                        @endif
                                    </td>
                                    <td>{{ $invite->created_at->format('M d, Y') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('staff.invitation.delete', $invite) }}" class="d-inline" onsubmit="return confirm('Delete this pending invitation?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm border-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>

@if ($canManageStaff)
    <div class="modal fade" id="inviteStaffModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Invite staff</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('staff.invite') }}">
                    @csrf
                    <!-- NF-UI-018: Modal footer moved outside modal-body -->
<div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>
                            @error('email')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rooms</label>
                            <select name="rooms[]" class="form-select room-select @error('rooms') is-invalid @enderror" data-placeholder="Select rooms" multiple required>
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}" @selected(collect(old('rooms'))->contains($room->id))>{{ $room->name }}</option>
                                @endforeach
                            </select>
                            <div class="field-hint">Hold Ctrl (Windows) or Cmd (Mac) to select multiple rooms.</div>
                            @error('rooms')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Invite</button>
                    </div>
                    </div>
                </form>
            </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const hasErrors = {{ $errors->any() ? 'true' : 'false' }};
            if (hasErrors) {
                const modal = new bootstrap.Modal(document.getElementById('inviteStaffModal'));
                modal.show();
            }

            if (window.jQuery && jQuery.fn.select2) {
                const $roomSelect = jQuery('.room-select');
                if ($roomSelect.length) {
                    $roomSelect.select2({
                        dropdownParent: jQuery('#inviteStaffModal'),
                        width: '100%',
                        placeholder: $roomSelect.data('placeholder') || 'Select rooms',
                    });
                }
            }
        });
    </script>
@endif
@endsection
