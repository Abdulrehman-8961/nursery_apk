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
                            <h2 class="section-title">Daily text to parents</h2>
                            <p class="section-subtitle mb-0">Text sent to parents when a child is signed out. Off until switched on here.</p>
                        </div>
                        <span class="badge-soft">{{ $dailyTextEnabled ? 'On' : 'Off' }}</span>
                    </div>
                    <form method="POST" action="{{ route('super_admin.nurseries.daily-text.update', $nursery) }}">
                        @csrf
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="dailyTextEnabled" name="daily_text_enabled" value="1" {{ $dailyTextEnabled ? 'checked' : '' }}>
                            <label class="form-check-label" for="dailyTextEnabled">Send the daily text for this nursery</label>
                        </div>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </form>

                    <hr>
                    <div class="fw-semibold mb-2">Test for one child</div>
                    @error('daily_text')
                        <div class="alert alert-danger py-2">{{ $message }}</div>
                    @enderror
                    <form method="POST" action="{{ route('super_admin.nurseries.daily-text.test', $nursery) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label">Child</label>
                            <select class="form-select" name="child_id" required>
                                @foreach ($children as $child)
                                    <option value="{{ $child->id }}" {{ (string) old('child_id') === (string) $child->id ? 'selected' : '' }}>{{ $child->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Day</label>
                            <input type="date" class="form-control" name="date" value="{{ old('date', now()->toDateString()) }}" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Send test to (mobile number)</label>
                            <input type="text" class="form-control" name="phone" value="{{ old('phone') }}" placeholder="+447700900000">
                            <div class="form-text">The test goes only to this number, not to the parent.</div>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" name="send" value="0" class="btn btn-outline-secondary">Preview</button>
                            <button type="submit" name="send" value="1" class="btn btn-primary">Send test</button>
                        </div>
                    </form>
                    @if (session('daily_text_preview'))
                        <pre class="mt-3 p-2 border rounded bg-light small mb-0" style="white-space: pre-wrap;">{{ session('daily_text_preview') }}</pre>
                    @endif
                </div>

                @php
                    $subscriptionStatus = match (true) {
                        $nursery->isBillingPaused() => 'Paused',
                        $nursery->isOnTrial() => 'Free trial',
                        $nursery->gateway_status === 'past_due' => 'Past due',
                        $nursery->isTrialCanceled() => 'Trial cancelled',
                        $nursery->isSubscriptionLocked() => 'Locked',
                        $nursery->gateway_status === 'active' && $nursery->isSubscriptionActive() => 'Active',
                        default => 'Not started',
                    };
                @endphp
                <div class="section-card mt-3">
                    <div class="section-header">
                        <div>
                            <h2 class="section-title">Subscription</h2>
                            <p class="section-subtitle mb-0">Give free time or pause charging for this nursery.</p>
                        </div>
                        <span class="badge-soft">{{ $subscriptionStatus }}</span>
                    </div>

                    <div class="sub-summary mb-3">
                        <div>
                            <div class="text-muted small">Next charge date</div>
                            <div class="fw-semibold">
                                {{ $nursery->isBillingPaused() ? 'Paused' : (optional($nursery->current_period_end)->format('d/m/Y') ?? '-') }}
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Card on file</div>
                            <div class="fw-semibold">
                                {{ $nursery->gateway_payment_method_id ? trim(($nursery->last_payment_method_brand ?? 'Card') . ' ' . ($nursery->last_payment_method_last4 ? '•••• ' . $nursery->last_payment_method_last4 : '')) : 'None' }}
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('super_admin.nurseries.billing.free-until', $nursery) }}" class="mb-3">
                        @csrf
                        <label class="form-label fw-semibold mb-1">Give free months</label>
                        <div class="sub-row">
                            <select class="form-select" name="free_months" required>
                                <option value="">Choose months…</option>
                                @foreach ([1, 2, 3, 6, 12] as $months)
                                    <option value="{{ $months }}">+{{ $months }} {{ \Illuminate\Support\Str::plural('month', $months) }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary">Add</button>
                        </div>
                        <div class="form-text mt-1">Added to the next charge date. Nothing is charged until then.</div>
                    </form>

                    <form method="POST" action="{{ route('super_admin.nurseries.billing.free-until', $nursery) }}" class="mb-3">
                        @csrf
                        <label class="form-label fw-semibold mb-1">Or set the next charge date</label>
                        <div class="sub-row">
                            <input type="date" class="form-control" name="next_charge_date" required min="{{ now()->addDay()->toDateString() }}" value="{{ optional($nursery->current_period_end)->isFuture() ? $nursery->current_period_end->toDateString() : '' }}">
                            <button type="submit" class="btn btn-primary">Set</button>
                        </div>
                    </form>

                    <hr class="my-3">

                    <form method="POST" action="{{ route('super_admin.nurseries.billing.pause', $nursery) }}" class="sub-pause"
                          onsubmit="return confirm(@js($nursery->isBillingPaused() ? 'Resume charging for this nursery?' : 'Pause charging? The nursery keeps working and is not charged until you resume.'));">
                        @csrf
                        @if ($nursery->isBillingPaused())
                            <button type="submit" class="btn btn-success w-100"><i class="fa-solid fa-play me-2"></i>Resume charging</button>
                            <div class="form-text mt-1">Paused since {{ $nursery->billing_paused_at->format('d/m/Y') }}. If the charge date has passed, the card is charged on the next nightly run.</div>
                        @else
                            <button type="submit" class="btn btn-outline-warning w-100"><i class="fa-solid fa-pause me-2"></i>Pause charging</button>
                            <div class="form-text mt-1">The nursery keeps full access and is never locked while paused.</div>
                        @endif
                    </form>
                    <style>
                        .sub-summary { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 12px 14px; border: 1px solid rgba(31, 42, 55, .14); border-radius: 10px; background: var(--nursery-surface); }
                        .sub-summary > div + div { border-left: 1px solid rgba(31, 42, 55, .14); padding-left: 12px; }
                        .sub-row { display: flex; gap: 8px; }
                        .sub-row .form-select, .sub-row .form-control { flex: 1 1 auto; min-width: 0; height: 42px; border: 1px solid rgba(31, 42, 55, .2); border-radius: 10px; box-shadow: none; }
                        .sub-row .form-select:focus, .sub-row .form-control:focus { border-color: var(--nursery-primary); box-shadow: var(--nursery-ring); }
                        .sub-row .btn { flex: 0 0 84px; height: 42px; padding: 0 12px; border-radius: 10px; box-shadow: none; }
                        .sub-pause .btn { height: 42px; border-radius: 10px; box-shadow: none; border-width: 1px; }
                        .sub-pause .btn-outline-warning { color: #9a5b12; border-color: var(--nursery-accent); background: #fff8f0; }
                        .sub-pause .btn-outline-warning:hover { color: #fff; background: var(--nursery-accent); }
                    </style>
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
                                        <td class="text-muted">{{ optional($child->date_of_birth)->format('d/m/Y') ?? '-' }}</td>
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
