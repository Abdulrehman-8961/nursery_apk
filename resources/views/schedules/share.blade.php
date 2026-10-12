<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily Schedule - {{ $nursery->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-4">
        <div class="bg-white border rounded-3 p-4 mb-3">
            <div class="text-muted small">Nursery</div>
            <h1 class="h3 mb-1">Daily Schedule</h1>
            <div class="text-muted">{{ $nursery->name }} · {{ \Carbon\Carbon::parse($date)->format('D, d M Y') }}</div>
        </div>

        <div class="bg-white border rounded-3 p-4">
            @if ($schedule->slots->isEmpty())
                <p class="mb-0 text-muted">No schedule slots have been added.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Time</th>
                                <th>Activity</th>
                                <th>Notes</th>
                                <th>Staff</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($schedule->slots as $slot)
                                <tr>
                                    <td>{{ substr((string) $slot->start_time, 0, 5) }} - {{ substr((string) $slot->end_time, 0, 5) }}</td>
                                    <td class="fw-semibold">{{ $slot->title }}</td>
                                    <td>{{ $slot->notes ?: '-' }}</td>
                                    <td>{{ $slot->staff->pluck('name')->join(', ') ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </main>
</body>
</html>
