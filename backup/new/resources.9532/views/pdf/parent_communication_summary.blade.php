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
        .date { width: 90px; white-space: nowrap; }
        .num { width: 60px; text-align: center; }
        .email { width: 180px; }
        .phone { width: 120px; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'Parent Communication Summary',
            'meta' => $from->toDateString() . ' to ' . $to->toDateString(),
        ])

        <table>
            <thead>
                <tr>
                    <th class="date">Date</th>
                    <th>Child</th>
                    <th class="email">Parent email</th>
                    <th class="phone">Parent phone</th>
                    <th class="num">Msgs</th>
                    <th class="num">Photos</th>
                    <th class="num">Diaries</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr>
                        <td class="date">{{ $r['day'] }}</td>
                        <td><strong>{{ $r['child_name'] }}</strong></td>
                        <td class="email">{{ $r['parent_email'] ?: '—' }}</td>
                        <td class="phone">{{ $r['parent_phone'] ?: '—' }}</td>
                        <td class="num">{{ $r['messages'] }}</td>
                        <td class="num">{{ $r['photos'] }}</td>
                        <td class="num">{{ $r['diaries'] }}</td>
                        <td class="num">{{ $r['total'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8">No data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
