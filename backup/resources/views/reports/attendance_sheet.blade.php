@extends('layouts.app')

@section('page_heading', 'Attendance Sheet')

@section('content')
<div class="att-print">
    <div class="att-toolbar d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <div class="small text-muted">Week of</div>
            <input type="date" class="form-control form-control-sm" style="max-width: 160px;" value="{{ $selectedDate }}" data-att-date>
            <div class="small text-muted ms-2">Room</div>
            <select class="form-select form-select-sm" style="max-width: 220px;" data-att-room>
                <option value="">All rooms</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected((string) $selectedRoomId === (string) $room->id)>{{ $room->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-att-print>Print</button>
            <a href="{{ route('reports.attendance.index') }}" class="btn btn-outline-secondary btn-sm">Attendance Log</a>
        </div>
    </div>

    <div class="att-sheet">
        <div class="att-sheet-top">
            <div class="att-brand">
                @if (!empty($nursery?->logo_path))
                    <img class="att-brand-logo" src="{{ asset('public/' . $nursery->logo_path) }}" alt="Nursery logo">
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
                            <td class="att-name">{{ $row['name'] }}</td>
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

        {{-- <div class="att-key">
            <strong>KEY:</strong> Not well = NW &nbsp;&nbsp; Unknown = UK &nbsp;&nbsp; Toilet Training = TT &nbsp;&nbsp; Out Of Town = OT
        </div> --}}
    </div>
</div>

<style>
    .att-sheet {
        background: #fff;
        border: 2px solid #111827;
        padding: 12px;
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
    .att-col-name { width: 22%; }
    .att-col-day { width: 15.6%; }
    .att-date { font-weight:700; font-size:11px; color:#374151; }
    .att-table tbody td { padding: 8px 8px; font-size: 12px; }
    .att-name { font-weight: 700; }
    .att-time { font-variant-numeric: tabular-nums; }
    .att-key { margin-top: 10px; font-size: 11px; color: #111827; }

    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        body { background:#fff !important; }
        .dashboard-sidebar, .dashboard-topbar, .att-toolbar { display:none !important; }
        .dashboard-main { padding: 0 !important; }
        .section-card { box-shadow:none !important; border:0 !important; padding:0 !important; }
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
