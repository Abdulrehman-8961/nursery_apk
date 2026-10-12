@extends('layouts.app')

@section('page_heading', 'Risk Assessment')

@section('content')
<div class="risk-print">
    <div class="risk-toolbar d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <div class="d-flex gap-2 align-items-center">
            <div class="small text-muted">Week of</div>
            <input type="date" class="form-control form-control-sm" style="max-width: 160px;" value="{{ $selectedDate }}" data-risk-date>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-risk-print>Print</button>
            {{-- <a href="{{ route('photo-pdfs.index') }}" class="btn btn-outline-secondary btn-sm">Weekly Child Photo</a> --}}
            <a href="{{ route('risk-assessment-items.index') }}" class="btn btn-outline-secondary btn-sm">Customize Items</a>
        </div>
    </div>

    <div class="risk-sheet">
        <div class="risk-sheet-top">
            <div class="risk-brand">
                @if (!empty($nursery?->logo_path))
                    <img class="risk-brand-logo" src="{{ asset('public/' . $nursery->logo_path) }}" alt="Nursery logo">
                @endif
                @php
                    $nurseryName = trim((string) ($nursery->name ?? '')) ?: config('app.name');
                    $email = trim((string) ($nursery?->owner?->email ?? ''));
                    $phone = trim((string) ($nursery?->phone ?? ''));
                    $addressLine = implode(', ', array_filter([
                        trim((string) ($nursery?->address ?? '')),
                        trim((string) ($nursery?->city ?? '')),
                        trim((string) ($nursery?->state ?? '')),
                        trim((string) ($nursery?->postal_code ?? '')),
                        trim((string) ($nursery?->country ?? '')),
                    ], fn ($v) => $v !== ''));
                @endphp
                <div class="risk-brand-name">{{ $nurseryName }}</div>
                @if ($email !== '')
                    <div class="risk-brand-sub">{{ $email }}</div>
                @endif
                @if ($phone !== '')
                    <div class="risk-brand-sub">{{ $phone }}</div>
                @endif
                @if ($addressLine !== '')
                    <div class="risk-brand-sub">{{ $addressLine }}</div>
                @endif
            </div>
            <div class="risk-sheet-title">DAILY RISK ASSESSMENT TICK SHEET</div>
            <div class="risk-sheet-meta">
                <div><strong>Date:</strong> {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0 risk-table">
                <thead class="table-light">
                    <tr>
                        <th class="risk-col-item">Item</th>
                        <th class="text-center risk-col-day">Mon</th>
                        <th class="text-center risk-col-day">Tues</th>
                        <th class="text-center risk-col-day">Wed</th>
                        <th class="text-center risk-col-day">Thur</th>
                        <th class="text-center risk-col-day">Fri</th>
                        <th class="risk-col-action">Action Taken</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php
                            $check = $checks->get($item->id);
                        @endphp
                        <tr data-risk-row data-item-id="{{ $item->id }}">
                            <td class="risk-item-cell">{{ $item->title }}</td>
                            @foreach (['mon','tue','wed','thu','fri'] as $day)
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input risk-checkbox" data-risk-day="{{ $day }}" @checked($check?->{$day})>
                                </td>
                            @endforeach
                            <td>
                                <textarea class="form-control form-control-sm risk-action" rows="2" placeholder="What action was taken?">{{ $check?->action_taken }}</textarea>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                No risk assessment items yet. Add them in "Customize Items".
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="alert alert-success mt-3 d-none risk-no-print" data-risk-saved>Saved.</div>
        <div class="alert alert-danger mt-3 d-none risk-no-print" data-risk-failed>Could not save. Please refresh and try again.</div>
    </div>
</div>

<style>
    .risk-sheet {
        background: #ffffff;
        border: 2px solid #111827;
        padding: 12px;
    }
    .risk-sheet-top {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        gap: 10px;
        padding: 8px 6px 12px 6px;
        border-bottom: 2px solid #111827;
        margin-bottom: 10px;
    }
    .risk-brand-name {
        font-weight: 800;
        letter-spacing: 0.5px;
        font-size: 18px;
        line-height: 1.1;
    }
    .risk-brand-logo {
        max-height: 42px;
        max-width: 180px;
        object-fit: contain;
        display: block;
        margin-bottom: 6px;
    }
    .risk-brand-sub {
        color: #374151;
        font-size: 12px;
        margin-top: 2px;
    }
    .risk-sheet-title {
        text-align: center;
        font-weight: 800;
        font-size: 14px;
        letter-spacing: 0.9px;
    }
    .risk-sheet-meta {
        text-align: right;
        font-size: 12px;
        color: #111827;
    }

    .risk-table td, .risk-table th { vertical-align: middle; }
    .risk-action { resize: vertical; }
    .risk-table {
        table-layout: fixed;
        width: 100%;
        border: 1px solid #111827;
    }
    .risk-table th, .risk-table td {
        border: 1px solid #111827;
    }
    .risk-table thead th {
        background: #f3f4f6;
        color: #111827;
        font-weight: 800;
        font-size: 12px;
        padding: 8px 10px;
    }
    .risk-table tbody td {
        padding: 8px 10px;
        font-size: 12px;
    }
    .risk-col-item { width: 40%; }
    .risk-col-day { width: 7%; }
    .risk-col-action { width: 25%; }
    .risk-item-cell { font-weight: 700; }
    .risk-checkbox { width: 16px; height: 16px; }
    .risk-action { font-size: 12px; }
    .risk-action-print {
        display: none;
        font-size: 12px;
        margin: 0;
        white-space: pre-wrap;
        word-break: break-word;
    }

    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        body { background: #ffffff !important; }
        .dashboard-sidebar, .dashboard-topbar, .risk-toolbar, .risk-no-print { display: none !important; }
        .dashboard-main { padding: 0 !important; }
        .section-card { box-shadow: none !important; border: 0 !important; padding: 0 !important; }
        .risk-sheet { border-color: #000 !important; }
        .risk-table th, .risk-table td { border-color: #000 !important; }
        .risk-table thead th { background: #e5e7eb !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        textarea.risk-action {
            display: none !important;
        }
        .risk-action-print {
            display: block !important;
        }
        input.risk-checkbox {
            appearance: none;
            -webkit-appearance: none;
            width: 16px;
            height: 16px;
            border: 1px solid #000;
            border-radius: 2px;
            position: relative;
        }
        input.risk-checkbox:checked::after {
            content: '✓';
            position: absolute;
            left: 2px;
            top: -2px;
            font-size: 16px;
            font-weight: 800;
            color: #000;
            line-height: 16px;
        }
        a { text-decoration: none !important; color: #000 !important; }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const upsertUrl = @json(route('risk-assessment.upsert'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const weekStart = @json($weekStart);
    const saved = document.querySelector('[data-risk-saved]');
    const failed = document.querySelector('[data-risk-failed]');
    const dateInput = document.querySelector('[data-risk-date]');
    const printBtn = document.querySelector('[data-risk-print]');

    const flash = (el) => {
        if (!el) return;
        el.classList.remove('d-none');
        setTimeout(() => el.classList.add('d-none'), 1200);
    };

    if (dateInput) {
        dateInput.addEventListener('change', () => {
            const url = new URL(window.location.href);
            url.searchParams.set('date', dateInput.value);
            window.location.assign(url.toString());
        });
    }
    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }

    const save = async (payload) => {
        const fd = new FormData();
        fd.append('_token', csrf);
        Object.keys(payload).forEach((k) => {
            if (payload[k] === null || typeof payload[k] === 'undefined') return;
            fd.append(k, payload[k]);
        });

        try {
            const res = await fetch(upsertUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd,
            });
            if (!res.ok) throw new Error('bad');
            flash(saved);
        } catch (e) {
            flash(failed);
        }
    };

    document.querySelectorAll('[data-risk-row]').forEach((row) => {
        row.addEventListener('change', (e) => {
            const cb = e.target;
            if (!(cb instanceof HTMLInputElement) || cb.type !== 'checkbox') return;
            const day = cb.getAttribute('data-risk-day');
            if (!day) return;
            save({
                item_id: row.getAttribute('data-item-id'),
                week_start_date: weekStart,
                day,
                checked: cb.checked ? 1 : 0,
            });
        });
    });

    let timer = null;
    document.querySelectorAll('[data-risk-row] .risk-action').forEach((ta) => {
        ta.addEventListener('input', () => {
            const row = ta.closest('[data-risk-row]');
            if (!row) return;
            if (timer) clearTimeout(timer);
            timer = setTimeout(() => {
                save({
                    item_id: row.getAttribute('data-item-id'),
                    week_start_date: weekStart,
                    action_taken: ta.value || '',
                });
            }, 600);
        });
    });

    const ensurePrintParagraph = (ta) => {
        const existing = ta.parentElement?.querySelector('.risk-action-print');
        if (existing) return existing;
        const p = document.createElement('p');
        p.className = 'risk-action-print';
        ta.insertAdjacentElement('afterend', p);
        return p;
    };

    const syncRiskActionPrintText = () => {
        document.querySelectorAll('textarea.risk-action').forEach((ta) => {
            if (!(ta instanceof HTMLTextAreaElement)) return;
            const p = ensurePrintParagraph(ta);
            p.textContent = ta.value || '';
        });
    };

    syncRiskActionPrintText();
    document.querySelectorAll('textarea.risk-action').forEach((ta) => {
        ta.addEventListener('input', syncRiskActionPrintText);
        ta.addEventListener('change', syncRiskActionPrintText);
    });

    window.addEventListener('beforeprint', syncRiskActionPrintText);
});
</script>
@endsection
