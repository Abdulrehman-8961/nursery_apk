<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Print pack</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #13201e; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        h2 { font-size: 12px; margin: 14px 0 4px; color: #106e69; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 4px 5px; text-align: left; vertical-align: top; }
        th { background: #e3f1f0; }
    </style>
</head>
<body>
    {{-- Same sections and columns as the website's Print Customisation page (sent from the app). --}}
    <h1>{{ $nursery->name }}</h1>
    <div class="muted">Print pack · {{ \Carbon\Carbon::parse($pack['date'])->format('d M Y') }}</div>

    @foreach ($pack['sections'] as $section)
        <h2>{{ $section['title'] }}</h2>
        <table>
            <thead>
                <tr>
                    @foreach ($section['columns'] as $column)
                        <th>{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($section['rows'] as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($section['columns']) }}">Nothing to show.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
</body>
</html>
