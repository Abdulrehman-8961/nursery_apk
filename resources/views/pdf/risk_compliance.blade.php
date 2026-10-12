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
        .date { width: 90px; white-space: nowrap; }
        .num { width: 90px; text-align: center; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'Risk Assessment Compliance',
            'meta' => $from->toDateString() . ' to ' . $to->toDateString() . ' | Weekly check summary',
        ])

        <table>
            <thead>
                <tr>
                    <th class="date">Date</th>
                    <th class="num">Total</th>
                    <th class="num">Ticked</th>
                    <th class="num">%</th>
                    <th class="num">Updated by</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reportRows as $row)
                    <tr>
                        <td class="date">{{ $row['date'] }}</td>
                        <td class="num">{{ $row['total_items'] }}</td>
                        <td class="num">{{ $row['is_trackable'] ? $row['ticked'] : '-' }}</td>
                        <td class="num">{{ $row['is_trackable'] ? ($row['completion_percent'] . '%') : '-' }}</td>
                        <td class="num">{{ $row['is_trackable'] ? $row['updated_by_users'] : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
