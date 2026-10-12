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
        th, td { border: 1px solid #111827; padding: 8px; }
        th { font-weight: 700; text-align: left; }
        .num { text-align: center; width: 50px; }
        .time { width: 70px; white-space: nowrap; }
        .date { width: 90px; white-space: nowrap; }
        .issue { width: 140px; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'Attendance Exceptions',
            'meta' => $from->toDateString() . ' to ' . $to->toDateString(),
        ])

        <table>
            <thead>
                <tr>
                    <th class="date">Date</th>
                    <th>Child</th>
                    <th class="time">Arrive</th>
                    <th class="time">Depart</th>
                    <th class="num">In</th>
                    <th class="num">Out</th>
                    <th class="issue">Issue</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr>
                        <td class="date">{{ $r['day'] }}</td>
                        <td><strong>{{ $r['child_name'] }}</strong></td>
                        <td class="time">{{ $r['arrive'] ?: '—' }}</td>
                        <td class="time">{{ $r['depart'] ?: '—' }}</td>
                        <td class="num">{{ $r['in_count'] }}</td>
                        <td class="num">{{ $r['out_count'] }}</td>
                        <td class="issue">{{ $r['issue'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No exceptions.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
