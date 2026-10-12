@extends('layouts.app')

@section('page_heading', 'Super Admin • Link')

@section('content')
    @php
        $currencyCode = strtoupper((string) config('services.square.currency', 'gbp'));
        $activeModal = session('payment_link_modal');
    @endphp

    <div class="container-fluid">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Link</h2>
                    <p class="section-subtitle mb-0">Create and manage payment links for users.</p>
                </div>
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#createLinkModal">Create Link</button>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Link</th>
                            <th>Amount</th>
                            <th>Valid till</th>
                            <th>Status</th>
                            <th>Created by</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($paymentLinks as $paymentLink)
                            @php
                                $publicUrl = route('payment_links.show', ['paymentLink' => $paymentLink->token]);
                                $isExpired = $paymentLink->isExpired();
                                $amountValue = number_format(((int) $paymentLink->payment_amount) / 100, 2, '.', '');
                                $editModalId = 'editLinkModal' . $paymentLink->id;
                                $shouldRestoreEditOld = $activeModal === 'edit-' . $paymentLink->id;
                                $editValidUntil = old('valid_until', optional($paymentLink->valid_until)->format('Y-m-d'));
                                $editAmount = old('payment_amount', $amountValue);
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">Link #{{ $paymentLink->id }}</div>
                                    <a href="{{ $publicUrl }}" target="_blank" class="small text-break">{{ $publicUrl }}</a>
                                </td>
                                <td>{{ $amountValue }} {{ $currencyCode }}</td>
                                <td>{{ optional($paymentLink->valid_until)->format('M d, Y') ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $isExpired ? 'bg-danger' : 'bg-success' }}">
                                        {{ $isExpired ? 'Expired' : 'Active' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $paymentLink->creator?->name ?? 'System' }}</div>
                                    <div class="text-muted small">{{ $paymentLink->creator?->email ?? '' }}</div>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2 flex-wrap justify-content-end">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-copy-link="{{ $publicUrl }}">Copy</button>
                                        <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#{{ $editModalId }}">Edit</button>
                                        <form method="POST" action="{{ route('super_admin.link.destroy', $paymentLink) }}" class="d-inline-block m-0" onsubmit="return confirm('Delete this payment link?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <div class="text-muted">No payment links created yet.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    @foreach ($paymentLinks as $paymentLink)
        @php
            $amountValue = number_format(((int) $paymentLink->payment_amount) / 100, 2, '.', '');
            $editModalId = 'editLinkModal' . $paymentLink->id;
            $shouldRestoreEditOld = $activeModal === 'edit-' . $paymentLink->id;
            $editValidUntil = old('valid_until', optional($paymentLink->valid_until)->format('Y-m-d'));
            $editAmount = old('payment_amount', $amountValue);
        @endphp
        <div class="modal fade" id="{{ $editModalId }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('super_admin.link.update', $paymentLink) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Link #{{ $paymentLink->id }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            @if ($shouldRestoreEditOld && $errors->updatePaymentLink->any())
                                <div class="alert alert-danger">
                                    {{ $errors->updatePaymentLink->first() }}
                                </div>
                            @endif

                            <div class="mb-3">
                                <label class="form-label">Valid till</label>
                                <input type="date" class="form-control" name="valid_until" min="{{ now()->toDateString() }}" value="{{ $shouldRestoreEditOld ? $editValidUntil : optional($paymentLink->valid_until)->format('Y-m-d') }}" required>
                            </div>

                            <div class="mb-0">
                                <label class="form-label">Payment amount ({{ $currencyCode }})</label>
                                <input type="number" step="0.01" min="0.01" class="form-control" name="payment_amount" value="{{ $shouldRestoreEditOld ? $editAmount : $amountValue }}" placeholder="50.00" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Link</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    <div class="modal fade" id="createLinkModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('super_admin.link.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Create Link</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->createPaymentLink->any())
                            <div class="alert alert-danger">
                                {{ $errors->createPaymentLink->first() }}
                            </div>
                        @endif

                        <div class="mb-3">
                            <label class="form-label">Valid till</label>
                            <input type="date" class="form-control" name="valid_until" min="{{ now()->toDateString() }}" value="{{ old('valid_until') }}" required>
                        </div>

                        <div class="mb-0">
                            <label class="form-label">Payment amount ({{ $currencyCode }})</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" name="payment_amount" value="{{ old('payment_amount') }}" placeholder="50.00" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Link</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalKey = @json($activeModal);
            if (modalKey && window.bootstrap) {
                const modalId = modalKey === 'create'
                    ? 'createLinkModal'
                    : `editLinkModal${modalKey.replace('edit-', '')}`;

                const modalElement = document.getElementById(modalId);
                if (modalElement) {
                    window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            }

            document.querySelectorAll('[data-copy-link]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const url = button.getAttribute('data-copy-link');
                    if (!url) {
                        return;
                    }

                    try {
                        await navigator.clipboard.writeText(url);
                        const originalLabel = button.textContent;
                        button.textContent = 'Copied';
                        setTimeout(() => {
                            button.textContent = originalLabel;
                        }, 1200);
                    } catch (error) {
                        window.prompt('Copy this link:', url);
                    }
                });
            });
        });
    </script>
@endpush
