<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; }
        .wrap { padding: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #111827; padding: 6px; vertical-align: top; }
        th { background: #f3f4f6; font-weight: 700; text-align: left; }
        td.blank { height: 22px; }
    </style>
</head>
<body>
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => $listTitle ?? 'List of children',
            'meta' => 'Generated ' . now()->format('d/m/Y'),
        ])

        <table>
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th>{{ $columnLabels[$column] ?? \Illuminate\Support\Str::headline($column) }}</th>
                    @endforeach
                    @foreach ($blankColumns as $blankColumn)
                        <th>{{ $blankColumn }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($children as $child)
                    <tr>
                        @foreach ($columns as $column)
                            <td>{{ $valueFor($child, $column) ?: '-' }}</td>
                        @endforeach
                        @foreach ($blankColumns as $blankColumn)
                            <td class="blank"></td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ max(count($columns) + count($blankColumns), 1) }}">No children.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
