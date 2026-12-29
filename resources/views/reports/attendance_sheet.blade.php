@extends('layouts.app')

@section('page_heading', 'Weekly attendance sheet')

@section('content')
<div class="att-print">
    <div class="section-card att-toolbar no-print">
        <div class="section-header">
            <div>
                <h2 class="section-title">Weekly attendance sheet</h2>
                <p class="section-subtitle">Choose the week and room, then print a clean weekly register.</p>
            </div>
            <div class="phase-four-card-actions">
                <button type="button" class="btn btn-primary btn-sm" data-att-print>Print</button>
                <a href="{{ route('reports.attendance.index') }}" class="btn btn-outline-secondary btn-sm">Back to attendance</a>
            </div>
        </div>

        <div class="att-filter-grid">
            <div class="att-filter-field">
                <label class="form-label">Week of</label>
                <input type="date" class="form-control" value="{{ $selectedDate }}" data-att-date>
            </div>
            <div class="att-filter-field">
                <label class="form-label">Room</label>
                <select class="form-select" data-att-room>
                    <option value="">All rooms</option>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" @selected((string) $selectedRoomId === (string) $room->id)>{{ $room->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="att-sheet-preview">
        <div class="att-sheet">
            <div class="att-sheet-top">
                <div class="att-brand">
                    @if (!empty($nursery?->logo_path))
                        <img class="att-brand-logo" src="{{ \App\Support\Uploads::url($nursery->logo_path) }}" alt="Nursery logo">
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
                    <div class="att-brand-name">{{ $nurseryName }}</div>
                    @if ($email !== '')
                        <div class="att-brand-sub">{{ $email }}</div>
                    @endif
                    @if ($phone !== '')
                        <div class="att-brand-sub">{{ $phone }}</div>
                    @endif
                    @if ($addressLine !== '')
                        <div class="att-brand-sub">{{ $addressLine }}</div>
                    @endif
                </div>
                <div class="att-sheet-title">WEEKLY ATTENDANCE SHEET</div>
                <div class="att-sheet-meta">
                    <div><strong>Week Start:</strong> {{ \Carbon\Carbon::parse($weekStart)->format('d/m/Y') }}</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0 att-table">
                    <thead>
                        <tr>
                            <th class="att-col-name">Name</th>
                            @foreach ($weekDays as $day)
                                <th class="text-center att-col-day" colspan="2">
                                    {{ $day->format('D') }}<br>
                                    <span class="att-date">{{ $day->format('d/m') }}</span>
                                </th>
                            @endforeach
                        </tr>
                        <tr>
                            <th></th>
                            @foreach ($weekDays as $day)
                                <th class="text-center att-sub">Arrive</th>
                                <th class="text-center att-sub">Depart</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="att-name">
                                    <div>{{ $row['name'] }}</div>
                                    @if (!empty($row['medical_alerts']))
                                        <div class="att-alert">
                                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                                            {{ implode(' | ', array_slice($row['medical_alerts'], 0, 2)) }}
                                        </div>
                                    @endif
                                </td>
                                @foreach ($weekDays as $day)
                                    @php
                                        $key = $day->toDateString();
                                        $pair = $row['days'][$key] ?? ['arrive' => '', 'depart' => ''];
                                    @endphp
                                    <td class="text-center att-time">{{ $pair['arrive'] }}</td>
                                    <td class="text-center att-time">{{ $pair['depart'] }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 1 + (count($weekDays) * 2) }}" class="text-center text-muted py-4">No children found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Section 6: phones get a simple list; the table above is kept for wider screens and print. --}}
            <div class="att-mobile-list">
                @forelse ($rows as $row)
                    <div class="att-mobile-child">
                        <div class="att-mobile-name">{{ $row['name'] }}</div>
                        @if (!empty($row['medical_alerts']))
                            <div class="att-alert">
                                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                                {{ implode(' | ', array_slice($row['medical_alerts'], 0, 2)) }}
                            </div>
                        @endif
                        <dl class="att-mobile-days">
                            @foreach ($weekDays as $day)
                                @php
                                    $pair = $row['days'][$day->toDateString()] ?? ['arrive' => '', 'depart' => ''];
                                @endphp
                                <dt>{{ $day->format('D d/m') }}</dt>
                                <dd>
                                    @if ($pair['arrive'] === '' && $pair['depart'] === '')
                                        <span class="text-muted">-</span>
                                    @else
                                        {{ __('Arrive') }} {{ $pair['arrive'] !== '' ? $pair['arrive'] : '-' }}
                                        &middot; {{ __('Depart') }} {{ $pair['depart'] !== '' ? $pair['depart'] : '-' }}
                                    @endif
                                </dd>
                            @endforeach
                        </dl>
                    </div>
                @empty
                    <p class="text-center text-muted py-4 mb-0">No children found.</p>
                @endforelse
            </div>

            {{-- <div class="att-key">
                <strong>KEY:</strong> Not well = NW &nbsp;&nbsp; Unknown = UK &nbsp;&nbsp; Toilet Training = TT &nbsp;&nbsp; Out Of Town = OT
            </div> --}}
        </div>
    </div>
</div>

<style>
    .dashboard-content {
        padding-left: 1rem !important;
        padding-right: 1rem !important;
    }
    .att-print {
        width: 100%;
        max-width: none;
        margin: 1.5rem 0 0;
    }
    .att-toolbar {
        margin-bottom: 2rem;
        padding: 1.75rem;
    }
    .att-toolbar .section-header {
        margin-bottom: 1rem;
    }
    .att-filter-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        align-items: end;
    }
    .att-filter-field {
        display: grid;
        gap: 0.35rem;
        min-width: 180px;
    }
    .att-filter-field .form-label {
        margin-bottom: 0;
        color: var(--nursery-muted);
        font-size: 0.85rem;
        font-weight: 700;
    }
    .att-sheet-preview {
        border-radius: 18px;
        background: #ffffff;
        border: 1px solid rgba(31, 42, 55, 0.08);
        box-shadow: 0 16px 36px rgba(20, 33, 45, 0.08);
        padding: 1rem;
        overflow-x: auto;
        width: 100%;
    }
    .att-sheet {
        background: #fff;
        border: 2px solid #111827;
        padding: 12px;
        min-width: 980px;
        max-width: none;
        width: 100%;
        margin: 0;
    }
    .att-sheet-top {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        gap: 10px;
        padding: 8px 6px 12px 6px;
        border-bottom: 2px solid #111827;
        margin-bottom: 10px;
    }
    .att-brand-logo {
        max-height: 42px;
        max-width: 180px;
        object-fit: contain;
        display: block;
        margin-bottom: 6px;
    }
    .att-brand-name { font-weight: 800; font-size: 18px; line-height: 1.1; letter-spacing: .5px; }
    .att-brand-sub { color:#374151; font-size:12px; margin-top:2px; }
    .att-sheet-title { text-align:center; font-weight:800; font-size:14px; letter-spacing:.9px; }
    .att-sheet-meta { text-align:right; font-size:12px; color:#111827; }

    .att-table { table-layout: fixed; width: 100%; border:1px solid #111827; }
    .att-table th, .att-table td { border:1px solid #111827; }
    .att-table thead th {
        background:#f3f4f6;
        font-weight: 800;
        font-size: 12px;
        padding: 8px 8px;
        color:#111827;
    }
    .att-table thead .att-sub { font-weight: 700; font-size: 11px; }
    .att-col-name { width: 18%; }
    .att-col-day { width: 16.4%; }
    .att-date { font-weight:700; font-size:11px; color:#374151; }
    .att-table tbody td { padding: 8px 8px; font-size: 12px; }
    .att-name { font-weight: 700; }
    .att-alert {
        margin-top: 3px;
        color: #7a4d00;
        font-size: 10px;
        line-height: 1.25;
        font-weight: 800;
    }
    .att-time { font-variant-numeric: tabular-nums; }
    .att-key { margin-top: 10px; font-size: 11px; color: #111827; }

    @media (max-width: 991.98px) {
        .att-print {
            margin-top: 1.5rem;
        }
        .att-toolbar {
            margin-bottom: 1.25rem;
            padding: 1.25rem;
        }
        .att-sheet-preview {
            padding: 1rem;
        }
    }

    @media (max-width: 767.98px) {
        .att-filter-field {
            min-width: 100%;
        }
    }

    /* Section 6: simple list on phones, table on wider screens and when printing. */
    .att-mobile-list { display: none; }
    @media screen and (max-width: 767.98px) {
        .att-sheet-preview .table-responsive { display: none; }
        .att-sheet { min-width: 0; border: 0; padding: 0; }
        .att-sheet-top { grid-template-columns: 1fr; gap: 4px; }
        .att-brand, .att-brand-name, .att-brand-sub { min-width: 0; overflow-wrap: anywhere; }
        .att-mobile-list { display: grid; gap: 0.75rem; }
        .att-mobile-child { border: 1px solid #e5e7eb; border-radius: 10px; padding: 0.75rem; }
        .att-mobile-name { font-weight: 700; margin-bottom: 0.25rem; }
        .att-mobile-days { display: grid; grid-template-columns: auto 1fr; gap: 0.2rem 0.75rem; margin: 0.5rem 0 0; font-size: 0.875rem; }
        .att-mobile-days dt { font-weight: 600; color: #4b5563; }
        .att-mobile-days dd { margin: 0; }
    }

    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        body { background:#fff !important; }
        .dashboard-sidebar, .dashboard-topbar, .att-toolbar { display:none !important; }
        .dashboard-main { padding: 0 !important; }
        .section-card { box-shadow:none !important; border:0 !important; padding:0 !important; }
        .att-print { max-width: none; margin: 0; }
        .att-sheet-preview { border: 0; box-shadow: none; padding: 0; overflow: visible; }
        .att-sheet { min-width: 0; max-width: none; margin: 0; border: 2px solid #111827; }
        .att-table thead th { background:#e5e7eb !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const dateInput = document.querySelector('[data-att-date]');
    const roomSelect = document.querySelector('[data-att-room]');
    const printBtn = document.querySelector('[data-att-print]');

    const go = () => {
        const url = new URL(window.location.href);
        if (dateInput?.value) url.searchParams.set('date', dateInput.value);
        if (roomSelect?.value) url.searchParams.set('room_id', roomSelect.value);
        else url.searchParams.delete('room_id');
        window.location.assign(url.toString());
    };

    if (dateInput) dateInput.addEventListener('change', go);
    if (roomSelect) roomSelect.addEventListener('change', go);
    if (printBtn) printBtn.addEventListener('click', () => window.print());
});
</script>
@endsection
