@extends('layouts.app')

@section('page_heading', 'Low Stock Sent')

@section('content')
<div class="row g-3">
    <div class="col-12 col-lg-3">
        @include('partials.settings_sidebar')
    </div>
    <div class="col-12 col-lg-9">
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title mb-0">Sent Low Stock List</h2>
                    <div class="text-muted small">
                        Sent {{ optional($list->sent_at)->format('M d, Y g:i A') }} by {{ $list->user?->name ?? '—' }}.
                    </div>
                </div>
                <div class="d-flex gap-2 phase-four-card-actions">
                    <a href="{{ route('low-stock.export.csv', $list) }}" class="btn btn-outline-secondary btn-sm">Export CSV</a>
                    <a href="{{ route('low-stock.export.pdf', $list) }}" class="btn btn-outline-secondary btn-sm">Export PDF</a>
                    <a href="{{ route('low-stock.history') }}" class="btn btn-outline-secondary btn-sm">Back</a>
                    <button type="button" class="btn btn-success btn-sm" data-low-stock-resend>Resend Email</button>
                </div>
            </div>

            @if (($list->items?->count() ?? 0) > 0)
                <div class="alert alert-warning d-flex align-items-center gap-2 phase-four-alert">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <div>
                        <strong>Low stock alert:</strong>
                        {{ $list->items->count() }} item{{ $list->items->count() === 1 ? '' : 's' }} were included in this list.
                    </div>
                </div>
            @endif

            <div class="row g-3">
                <div class="col-12 col-lg-7">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 30px;">#</th>
                                    <th>Item</th>
                                    <th style="width: 90px;">Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($list->items as $idx => $item)
                                    <tr>
                                        <td class="text-muted">{{ $idx + 1 }}</td>
                                        <td class="fw-semibold">{{ $item->item }}</td>
                                        <td>
                                            @if (!is_null($item->quantity))
                                                <span class="badge text-bg-light">{{ $item->quantity }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted small">No items.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12 col-lg-5">
                    <div class="small text-muted">Message / Notes</div>
                    <div class="mt-2 p-3 border rounded-3 bg-light" style="white-space: pre-wrap;">
                        {{ $list->message ?: '—' }}
                    </div>
                    <div class="text-muted small mt-2">
                        Recipient: {{ config('mail.low_stock_to') ?: ($nursery->owner?->email ?? 'Not configured') }}
                    </div>
                    <div class="alert alert-success mt-3 d-none" data-low-stock-success></div>
                    <div class="alert alert-danger mt-3 d-none" data-low-stock-fail></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const resendBtn = document.querySelector('[data-low-stock-resend]');
    const ok = document.querySelector('[data-low-stock-success]');
    const fail = document.querySelector('[data-low-stock-fail]');
    const csrf = document.querySelector('meta[name=\"csrf-token\"]')?.getAttribute('content') || '';
    const resendUrl = @json(route('low-stock.resend', $list));

    const flash = (el, text) => {
        if (!el) return;
        el.textContent = text || '';
        el.classList.toggle('d-none', !text);
    };

    if (!resendBtn) return;
    resendBtn.addEventListener('click', async () => {
        flash(ok, '');
        flash(fail, '');
        if (!confirm('Resend this email?')) return;
        resendBtn.disabled = true;
        const original = resendBtn.textContent;
        resendBtn.textContent = 'Sending...';
        try {
            const fd = new FormData();
            fd.append('_token', csrf);
            const res = await fetch(resendUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                flash(fail, data?.message || 'Could not resend.');
                return;
            }
            flash(ok, data?.message || 'Email resent.');
        } finally {
            resendBtn.disabled = false;
            resendBtn.textContent = original;
        }
    });
});
</script>
@endsection
