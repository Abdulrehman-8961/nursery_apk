<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; }
        .wrap { padding: 8px; }
        .header { margin-bottom: 10px; }
        .brand { display: flex; align-items: center; gap: 10px; }
        .logo { max-height: 40px; max-width: 160px; object-fit: contain; }
        .title { font-size: 18px; font-weight: 700; margin: 0; }
        .meta { margin-top: 4px; color: #4b5563; font-size: 12px; }

        table { width: 100%; border-collapse: collapse; border: 1px solid #111827; }
        th, td { border: 1px solid #111827; padding: 10px 10px; vertical-align: top; }
        th { background: #ffffff; font-weight: 700; text-align: left; }
        .time { width: 160px; white-space: nowrap; font-weight: 700; }
        .activity { width: auto; }
        .staff { color: #374151; font-size: 11px; margin-top: 2px; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'Daily Schedule',
            'meta' => $schedule->schedule_date->toDateString(),
        ])

        <table>
            <thead>
                <tr>
                    <th class="time">Time</th>
                    <th class="activity">Activity</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($slots as $slot)
                    <tr>
                        <td class="time">{{ substr($slot->start_time, 0, 5) }} – {{ substr($slot->end_time, 0, 5) }}</td>
                        <td class="activity">
                            <div><strong>{{ $slot->title }}</strong></div>
                            @if ($slot->staff->count() > 0)
                                <div class="staff">Staff: {{ $slot->staff->pluck('name')->implode(', ') }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">No slots.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
