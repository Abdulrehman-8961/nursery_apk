<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        .wrap { padding: 10px; }
        table { width: 100%; border-collapse: collapse; border: 1px solid #111827; }
        th, td { border: 1px solid #111827; padding: 6px 5px; vertical-align: top; }
        th { font-weight: 700; background: #e5e7eb; }
        .day { width: 90px; text-align: left; }
        .notes { margin-top: 10px; }
    </style>
</head>
<body>
    {{-- The website's Weekly Menu page (or a menu template) printed as a PDF. --}}
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => $title,
            'meta' => $meta,
        ])

        <table>
            <thead>
                <tr>
                    <th class="day">Day</th>
                    @foreach ($layout['meals'] as $meal)
                        <th>{{ $meal }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($layout['days'] as $day)
                    <tr>
                        <th class="day">{{ $day }}</th>
                        @foreach ($layout['meals'] as $index => $meal)
                            <td>{!! nl2br(e($cells[$day][$index] ?? '')) !!}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if (! empty($notes))
            <div class="notes"><strong>Comments or changes:</strong> {!! nl2br(e($notes)) !!}</div>
        @endif
    </div>
</body>
</html>
