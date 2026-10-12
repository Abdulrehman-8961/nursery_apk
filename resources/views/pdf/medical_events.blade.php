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
        .when { width: 110px; white-space: nowrap; }
        .type { width: 90px; }
        .user { width: 150px; }
        .room { width: 110px; }
        .children { width: 180px; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'Medical Events',
            'meta' => $from->toDateString() . ' to ' . $to->toDateString(),
        ])

        <table>
            <thead>
                <tr>
                    <th class="when">When</th>
                    <th class="type">Type</th>
                    <th class="user">User</th>
                    <th class="room">Room</th>
                    <th class="children">Children</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($events as $e)
                    <tr>
                        <td class="when">{{ optional($e['when'])->format('Y-m-d H:i') }}</td>
                        <td class="type">{{ str_replace('_', ' ', $e['type']) }}</td>
                        <td class="user">
                            <div><strong>{{ $e['user'] ?: '—' }}</strong></div>
                            <div style="color:#6b7280; font-size:10px;">{{ $e['role'] ?: '' }}</div>
                        </td>
                        <td class="room">{{ $e['room'] ?: '—' }}</td>
                        <td class="children">{{ $e['children'] ?: '—' }}</td>
                        <td>{{ $e['details'] ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No events.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
