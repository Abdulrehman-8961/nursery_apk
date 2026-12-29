<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; }
        .wrap { padding: 10px; }
        table { width: 100%; border-collapse: collapse; border: 1px solid #111827; }
        th, td { border: 1px solid #111827; padding: 6px 4px; }
        th { font-weight: 700; text-align: center; background: #e5e7eb; }
        .name { text-align: left; width: 170px; }
        .alert { color: #b91c1c; font-size: 9px; margin-top: 2px; }
        .time { text-align: center; width: 42px; }
        .date { font-weight: 400; font-size: 9px; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'WEEKLY ATTENDANCE SHEET',
            'meta' => 'Week Start: ' . \Carbon\Carbon::parse($weekStart)->format('d/m/Y'),
        ])

        <table>
            <thead>
                <tr>
                    <th class="name">Name</th>
                    @foreach ($weekDays as $day)
                        <th colspan="2">{{ $day->format('D') }}<br><span class="date">{{ $day->format('d/m') }}</span></th>
                    @endforeach
                </tr>
                <tr>
                    <th></th>
                    @foreach ($weekDays as $day)
                        <th>Arrive</th>
                        <th>Depart</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="name">
                            {{ $row['name'] }}
                            @if (!empty($row['medical_alerts']))
                                <div class="alert">{{ implode(' | ', array_slice($row['medical_alerts'], 0, 2)) }}</div>
                            @endif
                        </td>
                        @foreach ($weekDays as $day)
                            @php($pair = $row['days'][$day->toDateString()] ?? ['arrive' => '', 'depart' => ''])
                            <td class="time">{{ $pair['arrive'] }}</td>
                            <td class="time">{{ $pair['depart'] }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ 1 + count($weekDays) * 2 }}">No children found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
