<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        .wrap { padding: 10px; }
        .header { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
        .logo { max-height: 40px; max-width: 160px; object-fit: contain; display: block; }
        .title { font-size: 18px; font-weight: 700; margin: 0; }
        .meta { margin-top: 2px; color: #4b5563; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; border: 1px solid #111827; }
        th, td { border: 1px solid #111827; padding: 8px; vertical-align: top; }
        th { font-weight: 700; text-align: left; }
        .dt { width: 120px; white-space: nowrap; }
        .dur { width: 70px; white-space: nowrap; }
        .user { width: 140px; }
        .room { width: 110px; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'Sleep Report',
            'meta' => $from->toDateString() . ' to ' . $to->toDateString(),
        ])

        <table>
            <thead>
                <tr>
                    <th class="dt">Start</th>
                    <th class="dt">End</th>
                    <th class="dur">Minutes</th>
                    <th class="user">User</th>
                    <th class="room">Room</th>
                    <th>Children</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sleeps as $s)
                    <tr>
                        <td class="dt">{{ optional($s->start_time)->format('Y-m-d H:i') }}</td>
                        <td class="dt">{{ optional($s->end_time)->format('Y-m-d H:i') }}</td>
                        <td class="dur">{{ (int) ($s->duration_minutes ?? 0) }}</td>
                        <td class="user">
                            <div><strong>{{ $s->user?->name ?? '—' }}</strong></div>
                            <div style="color:#6b7280; font-size:10px;">{{ $s->user?->role ?? '' }}</div>
                        </td>
                        <td class="room">{{ $s->room?->name ?? '—' }}</td>
                        <td>{{ $s->children->pluck('name')->implode(', ') }}</td>
                        <td>{{ $s->note ?? '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No sessions.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
