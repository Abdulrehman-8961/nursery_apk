@php
    /** @var \App\Models\Nursery $nursery */
    /** @var \App\Models\Child $child */
    /** @var \Carbon\Carbon $today */
    /** @var \Carbon\Carbon $generatedAt */
    $parentName = trim(collect([$child->parent_title, $child->parent_name])->filter()->implode(' '));
    $parentLabel = $parentName !== '' ? $parentName : 'Not recorded';
    if (!empty($child->parent_relationship)) {
        $parentLabel .= ' (' . ucfirst((string) $child->parent_relationship) . ')';
    }
    $roomName = $child->room?->name ?? 'Not assigned';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily log - {{ $child->name }}</title>
    <style>
        @page {
            size: A4;
            margin: 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef2f5;
            color: #111827;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            line-height: 1.45;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 5;
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 12px;
            background: #ffffff;
            border-bottom: 1px solid #d1d5db;
        }

        .toolbar a,
        .toolbar button {
            border: 1px solid #9ca3af;
            background: #ffffff;
            color: #111827;
            border-radius: 6px;
            padding: 8px 14px;
            font: inherit;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .toolbar button {
            background: #0f766e;
            border-color: #0f766e;
            color: #ffffff;
        }

        .page {
            width: min(920px, calc(100% - 32px));
            margin: 22px auto;
            padding: 24px;
            background: #ffffff;
            border: 1px solid #d1d5db;
        }

        .document-title {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            padding: 8px 0 14px;
            border-bottom: 1px solid #d1d5db;
        }

        h1 {
            margin: 0;
            font-size: 24px;
            line-height: 1.15;
        }

        .subtitle {
            margin-top: 5px;
            color: #4b5563;
            font-size: 13px;
        }

        .generated {
            min-width: 180px;
            color: #4b5563;
            font-size: 12px;
            text-align: right;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin: 16px 0 18px;
        }

        .info-box {
            border: 1px solid #d1d5db;
            padding: 10px;
            min-height: 58px;
            background: #f9fafb;
        }

        .info-label {
            display: block;
            margin-bottom: 4px;
            color: #6b7280;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .info-value {
            display: block;
            font-size: 13px;
            font-weight: 700;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            margin: 18px 0 10px;
        }

        h2 {
            margin: 0;
            font-size: 17px;
        }

        .count {
            color: #4b5563;
            font-size: 12px;
        }

        .activity-section {
            margin-top: 12px;
            border: 1px solid #d1d5db;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .activity-section h3 {
            margin: 0;
            padding: 9px 12px;
            background: #e6f4f1;
            border-bottom: 1px solid #cbd5e1;
            color: #0f3f3a;
            font-size: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 9px 12px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
            text-align: left;
        }

        th {
            color: #374151;
            font-size: 11px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            background: #f9fafb;
        }

        tr:last-child td {
            border-bottom: 0;
        }

        .time {
            width: 95px;
            white-space: nowrap;
            font-weight: 800;
        }

        .details {
            font-size: 13px;
        }

        .meta {
            margin-top: 4px;
            color: #6b7280;
            font-size: 11px;
        }

        .empty-state {
            margin-top: 14px;
            padding: 18px;
            border: 1px solid #d1d5db;
            background: #f9fafb;
            color: #4b5563;
            text-align: center;
        }

        .footer-note {
            margin-top: 18px;
            padding-top: 10px;
            border-top: 1px solid #d1d5db;
            color: #6b7280;
            font-size: 11px;
            text-align: center;
        }

        @media (max-width: 760px) {
            .page {
                width: calc(100% - 20px);
                padding: 16px;
            }

            .document-title {
                display: block;
            }

            .generated {
                margin-top: 10px;
                text-align: left;
            }

            .info-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media print {
            body {
                background: #ffffff;
                font-size: 12px;
            }

            .no-print {
                display: none !important;
            }

            .page {
                width: auto;
                margin: 0;
                padding: 0;
                border: 0;
            }

            .info-box,
            .activity-section,
            th {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ route('children.edit', $child) }}">Back to child</a>
    </div>

    <main class="page">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'web',
            'title' => 'Daily Child Log',
            'meta' => $today->format('d M Y'),
        ])

        <section class="document-title">
            <div>
                <h1>Daily log for {{ $child->name }}</h1>
                <div class="subtitle">A short parent copy of today's nursery activity.</div>
            </div>
            <div class="generated">
                Generated {{ $generatedAt->format('d M Y, g:i A') }}<br>
                {{ $timezone }}
            </div>
        </section>

        <section class="info-grid" aria-label="Child log information">
            <div class="info-box">
                <span class="info-label">Date</span>
                <span class="info-value">{{ $today->format('d M Y') }}</span>
            </div>
            <div class="info-box">
                <span class="info-label">Child</span>
                <span class="info-value">{{ $child->name }}</span>
            </div>
            <div class="info-box">
                <span class="info-label">Parent/Guardian</span>
                <span class="info-value">{{ $parentLabel }}</span>
            </div>
            <div class="info-box">
                <span class="info-label">Room</span>
                <span class="info-value">{{ $roomName }}</span>
            </div>
        </section>

        <section>
            <div class="section-heading">
                <h2>Today's activity</h2>
                <div class="count">{{ count($rows) }} record{{ count($rows) === 1 ? '' : 's' }}</div>
            </div>

            @forelse ($sections as $section)
                <div class="activity-section">
                    <h3>{{ $section['title'] }}</h3>
                    <table>
                        <thead>
                            <tr>
                                <th class="time">Time</th>
                                <th>Log details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($section['rows'] as $row)
                                <tr>
                                    <td class="time">{{ $row['time'] ?: '-' }}</td>
                                    <td class="details">
                                        {{ $row['summary'] }}
                                        @if (!empty($row['staff']) || !empty($row['room']))
                                            <div class="meta">
                                                @if (!empty($row['staff']))
                                                    Staff: {{ $row['staff'] }}
                                                @endif
                                                @if (!empty($row['staff']) && !empty($row['room']))
                                                    |
                                                @endif
                                                @if (!empty($row['room']))
                                                    Room: {{ $row['room'] }}
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <div class="empty-state">No parent-facing logs were recorded for {{ $child->name }} today.</div>
            @endforelse
        </section>

        <div class="footer-note">
            This document is generated from Nursery Flow daily logs.
        </div>
    </main>

    <script>
        window.addEventListener('load', function () {
            window.setTimeout(function () {
                window.print();
            }, 350);
        });
    </script>
</body>
</html>
