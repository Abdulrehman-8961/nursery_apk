<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        .wrap { padding: 10px; }
        table { width: 100%; border-collapse: collapse; border: 1px solid #111827; }
        th, td { border: 1px solid #111827; padding: 7px 5px; vertical-align: top; }
        th { font-weight: 700; background: #e5e7eb; }
        .item { text-align: left; }
        .day { width: 42px; text-align: center; }
        .action { width: 210px; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'DAILY RISK ASSESSMENT TICK SHEET',
            'meta' => 'Date: ' . \Carbon\Carbon::parse($selectedDate)->format('d/m/Y'),
        ])

        <table>
            <thead>
                <tr>
                    <th class="item">Item</th>
                    <th class="day">Mon</th>
                    <th class="day">Tues</th>
                    <th class="day">Wed</th>
                    <th class="day">Thur</th>
                    <th class="day">Fri</th>
                    <th class="action">Action Taken</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    @php($check = $checks->get($item->id))
                    <tr>
                        <td class="item">{{ $item->title }}</td>
                        @foreach (['mon', 'tue', 'wed', 'thu', 'fri'] as $day)
                            <td class="day">{{ $check?->{$day} ? '✔' : '' }}</td>
                        @endforeach
                        <td class="action">{{ $check?->action_taken }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No risk assessment items yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
