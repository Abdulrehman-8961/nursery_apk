<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Daily Schedule - {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { border: 1px solid #d1d5db; padding: 8px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; }
    </style>
</head>
<body>
    <div class="muted">Nursery</div>
    <h1>Daily Schedule</h1>
    <div class="muted">{{ $nursery->name }} · {{ \Carbon\Carbon::parse($date)->format('D d/m/Y') }}</div>

    <table>
        <thead>
            <tr>
                <th style="width: 110px;">Time</th>
                <th>Activity</th>
                <th>Notes</th>
                <th style="width: 160px;">Staff</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($schedule->slots as $slot)
                <tr>
                    <td>{{ substr((string) $slot->start_time, 0, 5) }} - {{ substr((string) $slot->end_time, 0, 5) }}</td>
                    <td>{{ $slot->title }}</td>
                    <td>{{ $slot->notes ?: '-' }}</td>
                    <td>{{ $slot->staff->pluck('name')->join(', ') ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="muted">No schedule slots have been added.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
