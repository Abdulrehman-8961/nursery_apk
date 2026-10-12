@extends('layouts.app')

@section('page_heading', 'Super Admin • Nursery Details')

@section('content')
    <div class="container-fluid">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <div class="section-card">
                    <div class="section-header">
                        <div>
                            <h2 class="section-title mb-1">{{ $nursery->name }}</h2>
                            <p class="section-subtitle mb-0">#{{ $nursery->id }}</p>
                        </div>
                    </div>
                    <div class="text-muted small">Owner</div>
                    <div class="fw-semibold">{{ $nursery->owner?->name ?? '-' }}</div>
                    <div class="text-muted small mb-3">{{ $nursery->owner?->email ?? '' }}</div>
                    <div class="text-muted small">Address</div>
                    <div class="mb-3">{{ $nursery->address ?? '-' }}</div>
                    <div class="text-muted small">Phone</div>
                    <div>{{ $nursery->phone ?? '-' }}</div>
                </div>

                <div class="section-card mt-3">
                    <div class="section-header">
                        <div>
                            <h2 class="section-title">Billing</h2>
                            <p class="section-subtitle mb-0">Enable payment requirement and set monthly price for this nursery.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('super_admin.nurseries.billing.update', $nursery) }}">
                        @csrf
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="billingEnabled" name="billing_enabled" value="1" {{ $nursery->billing_enabled ? 'checked' : '' }}>
                            <label class="form-check-label" for="billingEnabled">Require subscription payment</label>
                        </div>

                        @php
                            $amountDollars = $nursery->billing_monthly_amount !== null ? number_format(((int) $nursery->billing_monthly_amount) / 100, 2, '.', '') : '';
                        @endphp
                        @php
                            $currencyCode = strtoupper((string) config('services.square.currency', 'gbp'));
                        @endphp
                        <div class="row g-2 align-items-end">
                            <div class="col-12">
                                <label class="form-label">Monthly amount ({{ $currencyCode }})</label>
                                <input type="number" step="0.01" min="0" class="form-control" name="billing_monthly_amount" value="{{ old('billing_monthly_amount', $amountDollars) }}" placeholder="50.00">
                                {{-- <div class="form-text">Entered in the configured currency; stored as the minor unit.</div> --}}
                            </div>
                            {{-- <div class="col-5">
                                <label class="form-label">Currency</label>
                                <input type="text" class="form-control text-uppercase" name="billing_currency" value="{{ old('billing_currency', $nursery->billing_currency ?? 'gbp') }}" placeholder="GBP">
                            </div> --}}
                        </div>

                        <button type="submit" class="btn btn-primary mt-3">Save</button>
                    </form>
                </div>

                <div class="section-card mt-3">
                    <div class="section-header">
                        <div>
                            <h2 class="section-title">Disable Nursery</h2>
                            <p class="section-subtitle mb-0">Temporarily block all nursery and staff access.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('super_admin.nurseries.disable.update', $nursery) }}">
                        @csrf
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="nurseryDisabled" name="disabled" value="1" {{ $nursery->disabled_at ? 'checked' : '' }}>
                            <label class="form-check-label" for="nurseryDisabled">Disable access for this nursery</label>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Reason (optional)</label>
                            <input type="text" class="form-control" name="disabled_reason" value="{{ old('disabled_reason', $nursery->disabled_reason) }}" placeholder="e.g., Under review, billing issue, etc.">
                        </div>
                        <button type="submit" class="btn btn-danger">Update</button>
                    </form>
                </div>
            </div>

            <div class="col-12 col-lg-8">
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
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($staff as $member)
                                    <tr>
                                        <td class="fw-semibold">{{ $member->name }}</td>
                                        <td class="text-muted">{{ $member->email }}</td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-primary" href="{{ route('super_admin.users.show', $member) }}">View</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">No staff.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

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
                                    <th>Room</th>
                                    <th>Gender</th>
                                    <th>DOB</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($children as $child)
                                    <tr>
                                        <td class="fw-semibold">{{ $child->name }}</td>
                                        <td class="text-muted">{{ $child->room?->name ?? '-' }}</td>
                                        <td class="text-muted">{{ $child->gender ?? '-' }}</td>
                                        <td class="text-muted">{{ optional($child->date_of_birth)->format('Y-m-d') ?? '-' }}</td>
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
            </div>
        </div>
    </div>
@endsection
