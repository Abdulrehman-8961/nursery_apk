@php
    /** @var \App\Models\Nursery $nursery */
    /** @var \App\Models\Child $child */
    /** @var \Carbon\Carbon $today */
    /** @var \Carbon\Carbon $generatedAt */
    $nurseryName = trim((string) ($nursery?->name ?? '')) ?: config('app.name');
    $ownerEmail = trim((string) ($nursery?->owner?->email ?? ''));
    $phone = trim((string) ($nursery?->phone ?? ''));
    $addressLine = collect([
        trim((string) ($nursery?->address ?? '')),
        trim((string) ($nursery?->city ?? '')),
        trim((string) ($nursery?->state ?? '')),
        trim((string) ($nursery?->postal_code ?? '')),
        trim((string) ($nursery?->country ?? '')),
    ])->filter()->implode(', ');
    $contactLine = collect([$phone, $ownerEmail])->filter()->implode(' | ');
    $parentName = trim(collect([$child->parent_title, $child->parent_name])->filter()->implode(' '));
    $parentLabel = $parentName !== '' ? $parentName : 'Not recorded';
    if (!empty($child->parent_relationship)) {
        $parentLabel .= ' (' . ucfirst((string) $child->parent_relationship) . ')';
    }
    $roomName = $child->room?->name ?? 'Not assigned';
    $logoSrc = null;
    if (!empty($nursery?->logo_path)) {
        $logoPath = \App\Support\Uploads::path($nursery->logo_path);
        if (is_file($logoPath)) {
            $logoSrc = $logoPath;
        }
    }
    $initial = strtoupper(substr($nurseryName, 0, 1));
    $fontPath = fn ($file) => str_replace('\\', '/', public_path('fonts/pdf/' . $file));
@endphp
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 16mm 14mm;
        }

        @font-face {
            font-family: 'Sora';
            font-style: normal;
            font-weight: 400;
            src: url("{{ $fontPath('sora-latin-400-normal.woff') }}") format('woff');
        }

        @font-face {
            font-family: 'Sora';
            font-style: normal;
            font-weight: 500;
            src: url("{{ $fontPath('sora-latin-500-normal.woff') }}") format('woff');
        }

        @font-face {
            font-family: 'Sora';
            font-style: normal;
            font-weight: 600;
            src: url("{{ $fontPath('sora-latin-600-normal.woff') }}") format('woff');
        }

        @font-face {
            font-family: 'Sora';
            font-style: normal;
            font-weight: 700;
            src: url("{{ $fontPath('sora-latin-700-normal.woff') }}") format('woff');
        }

        @font-face {
            font-family: 'Fraunces';
            font-style: normal;
            font-weight: 600;
            src: url("{{ $fontPath('fraunces-latin-600-normal.woff') }}") format('woff');
        }

        @font-face {
            font-family: 'Fraunces';
            font-style: normal;
            font-weight: 700;
            src: url("{{ $fontPath('fraunces-latin-700-normal.woff') }}") format('woff');
        }

        body {
            margin: 0;
            color: #172033;
            font-family: 'Sora', DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.45;
        }

        .page {
            width: 100%;
        }

        .letterhead {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            border: 1px solid #d7dee8;
            border-top: 5px solid #14766b;
            background: #f7fbfa;
        }

        .letterhead td {
            padding: 14px 16px;
            vertical-align: middle;
        }

        .brand-logo-cell {
            width: 68px;
        }

        .brand-logo {
            max-width: 58px;
            max-height: 58px;
            display: block;
        }

        .brand-mark {
            width: 52px;
            height: 52px;
            background: #14766b;
            color: #ffffff;
            font-size: 23px;
            font-weight: 700;
            line-height: 52px;
            text-align: center;
        }

        .brand-name {
            margin: 0 0 4px;
            color: #0f2f35;
            font-family: 'Fraunces', 'Sora', DejaVu Sans, serif;
            font-size: 18px;
            font-weight: 700;
        }

        .brand-contact {
            color: #516070;
            font-size: 9.5px;
            line-height: 1.35;
        }

        .doc-meta {
            width: 180px;
            text-align: right;
        }

        .doc-label {
            display: inline-block;
            padding: 5px 9px;
            background: #fdecc8;
            color: #5f4210;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .doc-date {
            margin-top: 8px;
            color: #0f2f35;
            font-family: 'Fraunces', 'Sora', DejaVu Sans, serif;
            font-size: 15px;
            font-weight: 700;
        }

        .doc-generated {
            margin-top: 4px;
            color: #667085;
            font-size: 9px;
        }

        .hero {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .hero-main {
            padding: 0 18px 0 0;
        }

        .eyebrow {
            color: #14766b;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        h1 {
            margin: 0;
            color: #111827;
            font-family: 'Fraunces', 'Sora', DejaVu Sans, serif;
            font-size: 25px;
            font-weight: 700;
            line-height: 1.15;
        }

        .hero-copy {
            margin-top: 6px;
            color: #5a6675;
            font-size: 10.5px;
        }

        .summary-panel {
            width: 172px;
            border-left: 4px solid #14766b;
            background: #f2f7f6;
            padding: 10px 12px;
        }

        .summary-number {
            color: #0f2f35;
            font-family: 'Fraunces', 'Sora', DejaVu Sans, serif;
            font-size: 24px;
            font-weight: 700;
            line-height: 1;
        }

        .summary-text {
            margin-top: 3px;
            color: #516070;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .info-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin: 12px 0 16px;
            border: 1px solid #d7dee8;
        }

        .info-table td {
            width: 25%;
            padding: 10px 12px;
            border-right: 1px solid #d7dee8;
            vertical-align: top;
            background: #ffffff;
        }

        .info-table td:last-child {
            border-right: 0;
        }

        .label {
            display: block;
            margin-bottom: 4px;
            color: #7a8796;
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .value {
            display: block;
            color: #172033;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.35;
        }

        .section-bar {
            width: 100%;
            border-collapse: collapse;
            margin: 18px 0 9px;
        }

        .section-title {
            color: #111827;
            font-family: 'Fraunces', 'Sora', DejaVu Sans, serif;
            font-size: 15px;
            font-weight: 700;
        }

        .section-note {
            color: #6b7280;
            font-size: 9px;
            text-align: right;
        }

        .activity-block {
            margin-bottom: 12px;
            border: 1px solid #d7dee8;
            page-break-inside: avoid;
        }

        .activity-heading {
            padding: 8px 11px;
            background: #eef7f5;
            border-bottom: 1px solid #d7dee8;
            color: #0f5f58;
            font-size: 12px;
            font-weight: 700;
        }

        .activity-table {
            width: 100%;
            border-collapse: collapse;
        }

        .activity-table td {
            padding: 10px 11px;
            border-bottom: 1px solid #edf1f5;
            vertical-align: top;
        }

        .activity-table tr:last-child td {
            border-bottom: 0;
        }

        .time-cell {
            width: 84px;
        }

        .time-pill {
            display: inline-block;
            padding: 5px 7px;
            border: 1px solid #b7ddd6;
            background: #eef7f5;
            color: #0f5f58;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap;
        }

        .entry-text {
            color: #172033;
            font-size: 11px;
            line-height: 1.5;
        }

        .entry-meta {
            margin-top: 5px;
            color: #6b7280;
            font-size: 9px;
        }

        .empty-state {
            margin-top: 8px;
            padding: 18px;
            border: 1px solid #d7dee8;
            background: #f7fbfa;
            color: #516070;
            text-align: center;
        }

        .footer-note {
            margin-top: 16px;
            padding: 9px 0 0;
            border-top: 1px solid #d7dee8;
            color: #7a8796;
            font-size: 9px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="page">
        <table class="letterhead">
            <tr>
                <td class="brand-logo-cell">
                    @if ($logoSrc)
                        <img class="brand-logo" src="{{ $logoSrc }}" alt="Nursery logo">
                    @else
                        <div class="brand-mark">{{ $initial }}</div>
                    @endif
                </td>
                <td>
                    <div class="brand-name">{{ $nurseryName }}</div>
                    <div class="brand-contact">
                        @if ($contactLine !== '')
                            <div>{{ $contactLine }}</div>
                        @endif
                        @if ($addressLine !== '')
                            <div>{{ $addressLine }}</div>
                        @endif
                    </div>
                </td>
                <td class="doc-meta">
                    <div class="doc-label">Daily Child Log</div>
                    <div class="doc-date">{{ $today->format('d/m/Y') }}</div>
                    <div class="doc-generated">Generated {{ $generatedAt->format('g:i A') }}</div>
                </td>
            </tr>
        </table>

        <table class="hero">
            <tr>
                <td class="hero-main">
                    <div class="eyebrow">Parent copy</div>
                    <h1>{{ $child->name }}'s day at nursery</h1>
                    <div class="hero-copy">
                        A clear, shortened record of the activity logged for {{ $child->name }} today.
                    </div>
                </td>
                <td class="summary-panel">
                    <div class="summary-number">{{ count($rows) }}</div>
                    <div class="summary-text">record{{ count($rows) === 1 ? '' : 's' }} logged today</div>
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <td>
                    <span class="label">Date</span>
                    <span class="value">{{ $today->format('d/m/Y') }}</span>
                </td>
                <td>
                    <span class="label">Child</span>
                    <span class="value">{{ $child->name }}</span>
                </td>
                <td>
                    <span class="label">Parent/Guardian</span>
                    <span class="value">{{ $parentLabel }}</span>
                </td>
                <td>
                    <span class="label">Room</span>
                    <span class="value">{{ $roomName }}</span>
                </td>
            </tr>
        </table>

        <table class="section-bar">
            <tr>
                <td class="section-title">Today's activity</td>
                <td class="section-note">{{ $timezone }}</td>
            </tr>
        </table>

        @forelse ($sections as $section)
            <div class="activity-block">
                <div class="activity-heading">{{ $section['title'] }}</div>
                <table class="activity-table">
                    <tbody>
                        @foreach ($section['rows'] as $row)
                            <tr>
                                <td class="time-cell">
                                    <span class="time-pill">{{ $row['time'] ?: '-' }}</span>
                                </td>
                                <td>
                                    <div class="entry-text">{{ $row['summary'] }}</div>
                                    @if (!empty($row['staff']) || !empty($row['room']))
                                        <div class="entry-meta">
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

        <div class="footer-note">
            This document was generated from Nursery Flow daily logs for parent communication.
        </div>
    </div>
</body>
</html>
