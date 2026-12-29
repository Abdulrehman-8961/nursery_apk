@extends('layouts.app')

@section('page_heading', 'Super Admin • User Details')

@section('content')
    @php
        $canImpersonate = \App\Support\Impersonation::canStart(auth()->user()) && (int) auth()->id() !== (int) $user->id;
    @endphp
    <div class="container-fluid">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
            <div class="text-muted small">Account, nursery context, rooms, staff, and children.</div>
            <div class="d-flex gap-2 flex-wrap">
                <a class="btn btn-sm btn-outline-primary" href="{{ route('super_admin.users.index') }}">Back</a>
                @if ($canImpersonate)
                    <form method="POST" action="{{ route('super_admin.users.impersonate', $user) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Login as user</button>
                    </form>
                @endif
                {{-- Section 8: turn off two-step login for someone who lost their phone. --}}
                @if ($user->hasTwoFactorEnabled() && $user->id !== auth()->id())
                    <form method="POST" action="{{ route('two-factor.reset', $user) }}"
                        onsubmit="return confirm('Turn off two-step login for this user?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-warning">Turn off two-step login</button>
                    </form>
                @endif
                @if ($nursery)
                    <a class="btn btn-sm btn-primary" href="{{ route('super_admin.nurseries.show', $nursery) }}">View nursery</a>
                @endif
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <div class="section-card">
                    <div class="section-header">
                        <div>
                            <h2 class="section-title mb-1">{{ $user->name }}</h2>
                            <p class="section-subtitle mb-0">{{ $user->email }}</p>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                        <span class="badge bg-secondary">{{ $user->role }}</span>
                        <span class="text-muted small">#{{ $user->id }}</span>
                    </div>
                    <div class="text-muted small">Nursery</div>
                    <div class="fw-semibold">{{ $nursery?->name ?? '-' }}</div>

                    @if (($user->role ?? null) === 'staff')
                        <hr>
                        <div class="text-muted small mb-2">Staff Timeline</div>
                        @if ($invitation)
                            <div class="mb-2">
                                <div class="text-muted small">Invited</div>
                                <div class="fw-semibold">{{ $invitation->created_at?->format('d/m/Y g:i A') ?? '-' }}</div>
                                <div class="text-muted small">By: {{ $invitation->inviter?->name ?? '-' }} ({{ $invitation->inviter?->email ?? '-' }})</div>
                            </div>
                            <div class="mb-0">
                                <div class="text-muted small">Joined / Accepted</div>
                                <div class="fw-semibold">
                                    {{ $invitation->accepted_at ? $invitation->accepted_at->format('d/m/Y g:i A') : 'Not accepted yet' }}
                                </div>
                                @if ($invitation->expires_at)
                                    <div class="text-muted small">Expires: {{ $invitation->expires_at->format('d/m/Y g:i A') }}</div>
                                @endif
                            </div>
                        @else
                            <div class="text-muted">No invitation record found for this staff email.</div>
                        @endif
                    @endif
                </div>
            </div>

            <div class="col-12 col-lg-8">
                @if (($user->role ?? null) === 'staff')
                    <div class="section-card mb-3">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Rooms Access</h2>
                                <p class="section-subtitle mb-0">{{ $staffRooms->count() }} room(s)</p>
                            </div>
                        </div>
                        @if ($staffRooms->isEmpty())
                            <div class="text-muted">No rooms assigned.</div>
                        @else
                            <div class="row g-2">
                                @foreach ($staffRooms as $room)
                                    <div class="col-12 col-md-6">
                                        <div class="border rounded p-2 d-flex justify-content-between">
                                            <div class="fw-semibold">{{ $room->name }}</div>
                                            <div class="text-muted small">#{{ $room->id }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <div class="section-card mb-3">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Rooms</h2>
                                <p class="section-subtitle mb-0">{{ $rooms->count() }} total</p>
                            </div>
                        </div>
                        @if ($rooms->isEmpty())
                            <div class="text-muted">No rooms.</div>
                        @else
                            <div class="row g-2">
                                @foreach ($rooms as $room)
                                    <div class="col-12 col-md-6">
                                        <div class="border rounded p-2 d-flex justify-content-between">
                                            <div class="fw-semibold">{{ $room->name }}</div>
                                            <div class="text-muted small">#{{ $room->id }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                @if (($user->role ?? null) !== 'staff')
                    <div class="section-card mb-3">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Staff</h2>
                                <p class="section-subtitle mb-0">{{ $staff->count() }} total</p>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($staff as $member)
                                        <tr>
                                            <td class="fw-semibold">{{ $member->name }}</td>
                                            <td class="text-muted">{{ $member->email }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center text-muted py-3">No staff.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if (($user->role ?? null) !== 'staff')
                    <div class="section-card">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Children</h2>
                                <p class="section-subtitle mb-0">{{ $children->count() }} total</p>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Gender</th>
                                        <th>DOB</th>
                                        <th>Room</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($children as $child)
                                        <tr>
                                            <td class="fw-semibold">{{ $child->name }}</td>
                                            <td class="text-muted">{{ $child->gender ?? '-' }}</td>
                                            <td class="text-muted">{{ optional($child->date_of_birth)->format('d/m/Y') ?? '-' }}</td>
                                            <td class="text-muted">#{{ $child->room_id ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">No children.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
